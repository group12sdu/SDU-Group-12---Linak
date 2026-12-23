# This file was generated with AI in order to help us launch the system quicker as mentioned in GenAI usage in Report
import os
import shutil
import signal
import socket
import subprocess
import sys
import time
import urllib.error
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent
COMPOSE_FILE = ROOT / "database" / "docker-compose.yml"
STARTUP_TIMEOUT_SECONDS = 120
PROCESSES = []


def run_command(command, *, cwd=ROOT, check=True, capture_output=False):
    return subprocess.run(
        command,
        cwd=str(cwd),
        check=check,
        capture_output=capture_output,
        text=True,
    )


def docker_info_ready(docker):
    result = run_command([docker, "info"], check=False, capture_output=True)
    return result.returncode == 0


def start_docker_desktop(docker):
    if os.name == "nt":
        docker_path = Path(docker).resolve()
        candidates = [
            docker_path.parent.parent.parent / "Docker Desktop.exe",
            Path(os.environ.get("ProgramFiles", r"C:\Program Files")) / "Docker" / "Docker" / "Docker Desktop.exe",
            Path(os.environ.get("LOCALAPPDATA", "")) / "Programs" / "Docker" / "Docker" / "Docker Desktop.exe",
            Path(os.environ.get("LOCALAPPDATA", "")) / "Programs" / "DockerDesktop" / "Docker Desktop.exe",
        ]
        desktop = next((path for path in candidates if path.is_file()), None)
        if desktop is None:
            raise RuntimeError("Docker is installed but stopped. Start Docker Desktop and run launch.py again.")
        subprocess.Popen([str(desktop)], cwd=str(ROOT))
    elif sys.platform == "darwin":
        run_command(["open", "-a", "Docker"], check=False)
    else:
        raise RuntimeError("Docker is not running. Start the Docker service and run launch.py again.")

    deadline = time.monotonic() + STARTUP_TIMEOUT_SECONDS
    while time.monotonic() < deadline:
        if docker_info_ready(docker):
            return
        time.sleep(2)
    raise RuntimeError("Docker Desktop did not become ready within 120 seconds.")


def wait_for_databases(docker):
    checks = [
        [docker, "compose", "-f", str(COMPOSE_FILE), "exec", "-T", "database", "pg_isready", "-U", "group12", "-d", "unidesk"],
        [docker, "compose", "-f", str(COMPOSE_FILE), "exec", "-T", "middleman-db", "pg_isready", "-U", "middleman_user", "-d", "middleman"],
    ]
    deadline = time.monotonic() + STARTUP_TIMEOUT_SECONDS
    while time.monotonic() < deadline:
        if all(run_command(check, check=False, capture_output=True).returncode == 0 for check in checks):
            print("PostgreSQL databases are ready.")
            return
        time.sleep(2)
    raise RuntimeError("PostgreSQL databases did not become ready within 120 seconds.")


def run_database_migration(docker):
    run_command([
        docker, "compose", "-f", str(COMPOSE_FILE), "run", "--rm", "migrate",
    ])
    print("Database migrations are complete.")


def check_process(process, name):
    return_code = process.poll()
    if return_code is not None:
        raise RuntimeError(f"{name} exited during startup with code {return_code}.")


def wait_for_http(url, process, name):
    deadline = time.monotonic() + STARTUP_TIMEOUT_SECONDS
    while time.monotonic() < deadline:
        check_process(process, name)
        try:
            with urllib.request.urlopen(url, timeout=2) as response:
                if response.status < 400:
                    print(f"{name} is ready at {url}")
                    return
        except urllib.error.HTTPError as error:
            if error.code < 500:
                print(f"{name} is ready at {url} (HTTP {error.code})")
                return
        except (OSError, urllib.error.URLError):
            time.sleep(1)
    raise RuntimeError(f"{name} did not become ready within 120 seconds: {url}")


def wait_for_port(host, port, process, name):
    deadline = time.monotonic() + STARTUP_TIMEOUT_SECONDS
    while time.monotonic() < deadline:
        check_process(process, name)
        try:
            with socket.create_connection((host, port), timeout=1):
                print(f"{name} is listening on {host}:{port}.")
                return
        except OSError:
            time.sleep(1)
    raise RuntimeError(f"{name} did not start listening on {host}:{port} within 120 seconds.")


def start_process(name, command, *, cwd):
    options = {"creationflags": subprocess.CREATE_NEW_PROCESS_GROUP} if os.name == "nt" else {"start_new_session": True}
    process = subprocess.Popen(command, cwd=str(cwd), **options)
    PROCESSES.append((name, process))
    return process


def php_command(arguments):
    php = shutil.which("php")
    if not php:
        raise RuntimeError("PHP 8.3 or newer was not found. Install PHP and ensure 'php' is on PATH.")
    command = [php, *arguments]
    if os.name == "nt" and Path(php).suffix.lower() in {".bat", ".cmd"}:
        return [os.environ.get("COMSPEC", "cmd.exe"), "/d", "/c", subprocess.list2cmdline(command)]
    return command


def stop_processes():
    for name, process in reversed(PROCESSES):
        if process.poll() is not None:
            continue
        try:
            if os.name == "nt":
                process.send_signal(signal.CTRL_BREAK_EVENT)
            else:
                os.killpg(process.pid, signal.SIGTERM)
        except (OSError, ProcessLookupError):
            process.terminate()
        try:
            process.wait(timeout=10)
        except subprocess.TimeoutExpired:
            process.kill()
            process.wait()
        print(f"Stopped {name}.")


def main():
    docker = shutil.which("docker")
    if not docker:
        raise RuntimeError("Docker CLI was not found. Install Docker Desktop and ensure 'docker' is on PATH.")
    if not docker_info_ready(docker):
        start_docker_desktop(docker)

    print("Starting PostgreSQL containers...")
    run_command([
        docker, "compose", "-f", str(COMPOSE_FILE), "up", "-d", "--build",
        "database", "middleman-db",
    ])
    wait_for_databases(docker)
    run_database_migration(docker)

    website_database = ROOT / "website" / "database" / "database.sqlite"
    fresh_database = not website_database.exists() or website_database.stat().st_size == 0
    if fresh_database:
        website_database.touch()

    hot_file = ROOT / "website" / "public" / "hot"
    if hot_file.exists():
        hot_file.unlink()

    run_command(php_command(["artisan", "migrate", "--force"]), cwd=ROOT / "website")
    if fresh_database:
        run_command(php_command(["artisan", "db:seed", "--force"]), cwd=ROOT / "website")

    backend = start_process(
        "Flask backend",
        [sys.executable, "-u", "main.py"],
        cwd=ROOT / "backend",
    )
    wait_for_http("http://127.0.0.1:8001/api/health", backend, "Flask backend")

    simulator = start_process(
        "WiFi2BLE simulator",
        [
            sys.executable, "-u", "main.py", "--port", "8002",
            "--log-level", "CRITICAL",
            "--no-user-simulation", "--desk-collision-chance", "3",
            "--desk-poweroff-chance", "0",
        ],
        cwd=ROOT / "wifi2ble-box-simulator-main" / "simulator",
    )
    wait_for_port("127.0.0.1", 8002, simulator, "WiFi2BLE simulator")

    website_command = php_command([
        "artisan", "serve", "--host=127.0.0.1", "--port=8000",
    ])
    website = start_process("Laravel website", website_command, cwd=ROOT / "website")
    wait_for_http("http://127.0.0.1:8000", website, "Laravel website")
    print("uniDesk is running at http://127.0.0.1:8000 (press Ctrl+C to stop the services).")
    return website.wait()


if __name__ == "__main__":
    try:
        exit_code = main()
    except KeyboardInterrupt:
        print("\nShutdown requested.")
        exit_code = 0
    except (OSError, subprocess.CalledProcessError, RuntimeError) as error:
        print(f"Startup failed: {error}", file=sys.stderr)
        exit_code = 1
    finally:
        stop_processes()
    raise SystemExit(exit_code)
