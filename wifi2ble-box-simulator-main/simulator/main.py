import json
import urllib.request
import argparse
import ssl
import random
import logging
import os
from pathlib import Path
from http.server import HTTPServer
from users import UserType
from desk_manager import DeskManager
from simple_rest_server import SimpleRESTServer

logger = logging.getLogger("main")

def setup_logging(log_level):
    """Configure logging based on the log level."""
    numeric_level = getattr(logging, log_level.upper(), None)
    if not isinstance(numeric_level, int):
        raise ValueError(f"Invalid log level: {log_level}")

    logging.basicConfig(
        level=numeric_level,
        format="%(asctime)s - %(name)s - %(levelname)s - %(message)s",
    )
    logger.info(f"Logging initialized at {log_level} level.")

def generate_desk_id():
    return ":".join(f"{random.randint(0, 255):02x}" for _ in range(6))

def generate_desk_name():
    return f"DESK {random.randint(1000, 9999)}"


def backend_auth_token():
    token = os.getenv("DESK_BACKEND_TOKEN")
    if token:
        return token

    env_file = Path(__file__).resolve().parents[2] / "backend" / ".env"
    if env_file.is_file():
        for line in env_file.read_text(encoding="utf-8").splitlines():
            key, separator, value = line.partition("=")
            if separator and key.strip() == "DESK_BACKEND_TOKEN":
                return value.strip().strip("\\\"'")
    return None


def synchronize_desks(desk_manager, database_desks):
    database_desk_ids = {str(desk["desk_id"]) for desk in database_desks}
    for desk_id in set(desk_manager.desks) - database_desk_ids:
        desk_manager.remove_desk(desk_id)

    failed_desk_ids = []
    for desk_id in database_desk_ids:
        if desk_id not in desk_manager.desks:
            added = desk_manager.add_desk(
                desk_id,
                f"DESK {desk_id}",
                "Desk-O-Matic Co.",
                UserType.ACTIVE
            )
            if not added and desk_id not in desk_manager.desks:
                failed_desk_ids.append(desk_id)

    missing_desk_ids = database_desk_ids - set(desk_manager.desks)
    failed_desk_ids = sorted(set(failed_desk_ids) | missing_desk_ids)
    if failed_desk_ids:
        raise RuntimeError(
            "Simulator failed to synchronize database desks: "
            + ", ".join(failed_desk_ids)
        )

    return len(database_desk_ids)


def run(server_class=HTTPServer, handler_class=SimpleRESTServer, port=8002, use_https=False, cert_file=None, key_file=None, 
        speed=60, no_user_simulation=False, collision_chance=3, poweroff_chance=3):
    logger.info(f"Initializing DeskManager with simulation speed: {speed}, collision chance: {collision_chance}%, poweroff chance: {poweroff_chance}%")
    desk_manager = DeskManager(speed, collision_chance / 100.0, poweroff_chance / 100.0)

    logger.info("Loading desks from backend...")

    backend_url = "http://localhost:8001/api/desks"

    try:
        headers = {}
        token = backend_auth_token()
        if token:
            headers["Authorization"] = f"Bearer {token}"
        request = urllib.request.Request(backend_url, headers=headers)
        with urllib.request.urlopen(request, timeout=10) as response:
            database_desks = json.loads(response.read().decode("utf-8"))

        logger.info(f"Received {len(database_desks)} desks from backend.")
        synchronized_count = synchronize_desks(desk_manager, database_desks)
        logger.info(f"Synchronized {synchronized_count} database desks with simulator.")

    except Exception as e:
        logger.error(f"Failed to load desks from backend: {e}")
        raise
    
    desk_manager.start_updates(no_user_simulation)

    def handler(*args, **kwargs):
        handler_class(desk_manager, *args, **kwargs)

    server_address = ("localhost", port)
    SimpleRESTServer.initialize_api_keys()
    httpd = server_class(server_address, handler)

    if use_https:
        if not cert_file or not key_file:
            logger.error("Both certificate and key files must be provided for HTTPS.")
            raise ValueError("Both certificate and key files must be provided for HTTPS.")
        context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
        context.load_cert_chain(certfile=cert_file, keyfile=key_file)

        httpd.socket = context.wrap_socket(httpd.socket, server_side=True)
        protocol = "HTTPS"
    else:
        protocol = "HTTP"

    logger.info(f"Starting {protocol} server on port {port}...")

    try:
        httpd.serve_forever()
    except KeyboardInterrupt:
        logger.info("Shutting down server...")
    finally:
        desk_manager.stop_updates()  # Stop the desk updates
        logger.info("Server stopped.")

"""
    To execute the script as HTTPS, use the following command:
        python main.py --port 8443 --https --certfile cert.pem --keyfile key.pem

    To execute the script as HTTP, use the following command:
        python main.py --port 8000
"""

if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Start a simple REST API server.")
    parser.add_argument("--port", type=int, default=8002, help="Port to run the server on (default: 8002)")
    parser.add_argument("--https", action="store_true", help="Enable HTTPS")
    parser.add_argument("--certfile", type=str, help="Path to the SSL certificate file")
    parser.add_argument("--keyfile", type=str, help="Path to the SSL key file")
    parser.add_argument("--speed", type=int, default=60, help="Simulation speed (default: 60)")
    parser.add_argument("--log-level", type=str, default="INFO", help="Logging level (DEBUG, INFO, WARNING, ERROR, CRITICAL)")
    parser.add_argument("--no-user-simulation", action="store_true", help="Disable simulated user interactions")
    parser.add_argument("--desk-collision-chance", type=int, default=3, help="Collision probability in percent (default: 3)")
    parser.add_argument("--desk-poweroff-chance", type=int, default=3, help="Chance in percent that a powered-on desk will power off on each check (default: 3)")

    args = parser.parse_args()

    setup_logging(args.log_level)

    logger.info("Starting server with the following configuration:")
    logger.info(f"Port: {args.port}")
    logger.info(f"HTTPS: {'Enabled' if args.https else 'Disabled'}")
    if args.https:
        logger.info(f"Certificate file: {args.certfile}")
        logger.info(f"Key file: {args.keyfile}")
    logger.info(f"Simulation speed: {args.speed}")
    logger.info(f"Logging level: {args.log_level}")

    run(
        port=args.port,
        use_https=args.https,
        cert_file=args.certfile,
        key_file=args.keyfile,
        speed=args.speed,
        no_user_simulation=args.no_user_simulation,
        collision_chance=args.desk_collision_chance,
        poweroff_chance=args.desk_poweroff_chance,
    )
