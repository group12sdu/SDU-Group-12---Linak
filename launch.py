# This file was generated with AI in order to help us launch the system quicker as mentioned in GenAI usage in Report
import hashlib
import os
import re
import shutil
import signal
import socket
import subprocess
import sys
import time
import urllib.error
import urllib.request
import webbrowser
from pathlib import Path

ROOT = Path(__file__).resolve().parent
COMPOSE_FILE = ROOT / "database" / "docker-compose.yml"
STARTUP_TIMEOUT_SECONDS = 120
PROCESSES = []
WEBSITE = ROOT / "website"
VENV = ROOT / ".venv"
# Non-default ports, so a locally installed PostgreSQL cannot get in the way.
DB_PORTS = {"database": ("MAIN_DB_PORT", "54320"), "middleman-db": ("MIDDLEMAN_DB_PORT", "54330")}
PHP_EXTENSIONS = ("curl", "dom", "fileinfo", "mbstring", "openssl", "pdo_sqlite", "xml")


def run_command(command, *, cwd=ROOT, check=True, capture_output=False):
    return subprocess.run(
        command,
        cwd=str(cwd),
        check=check,
        capture_output=capture_output,
        text=True,
    )


def tool(name, hint):
    # shutil.which finds npm.cmd and composer.bat on Windows, so PowerShell's script policy is not involved.
    path = shutil.which(name)
    if not path:
        raise RuntimeError(f"'{name}' was not found. {hint} Then open a new terminal.")
    if os.name == "nt" and Path(path).suffix.lower() in {".bat", ".cmd"}:
        return [os.environ.get("COMSPEC", "cmd.exe"), "/d", "/c", path]
    return [path]


def output_of(command):
    return run_command(command, capture_output=True).stdout.strip()


def check_prerequisites():
    if sys.version_info < (3, 9):
        raise RuntimeError("Python 3.9 or newer is required.")
    php = tool("php", "Install PHP 8.4.1 or newer.")
    version = output_of([*php, "-r", "echo PHP_VERSION;"])
    if tuple(map(int, re.findall(r"\d+", version)[:3])) < (8, 4, 1):
        raise RuntimeError(f"PHP 8.4.1 or newer is required, found {version}.")
    loaded = output_of([*php, "-m"]).lower().split()
    missing = [name for name in PHP_EXTENSIONS if name not in loaded]
    if missing:
        raise RuntimeError(f"Enable these PHP extensions: {', '.join(missing)}. Run 'php --ini' to find php.ini.")
    tool("composer", "Install Composer from https://getcomposer.org.")
    tool("npm", "Install Node.js LTS from https://nodejs.org.")
    node = output_of([*tool("node", "Install Node.js LTS."), "--version"])
    major, minor = map(int, re.findall(r"\d+", node)[:2])
    if not ((major == 20 and minor >= 19) or (major == 22 and minor >= 12) or major > 22):
        raise RuntimeError(f"Node.js 20.19+ or 22.12+ is required, found {node}.")


def fingerprint(*paths):
    digest = hashlib.sha256(sys.platform.encode())
    for path in paths:
        files = sorted(path.rglob("*")) if path.is_dir() else [path]
        for file in files:
            if file.is_file():
                digest.update(file.as_posix().encode() + file.read_bytes())
    return digest.hexdigest()


def run_if_changed(stamp, inputs, output, command, cwd):
    current = fingerprint(*inputs)
    if output.exists() and stamp.is_file() and stamp.read_text() == current:
        return
    print(f"Preparing {output.relative_to(ROOT)} ...")
    run_command(command, cwd=cwd)
    stamp.parent.mkdir(parents=True, exist_ok=True)
    stamp.write_text(current)


def prepare_python():
    python = VENV / ("Scripts/python.exe" if os.name == "nt" else "bin/python")
    if not (VENV / "ready").is_file():
        try:
            run_command([sys.executable, "-m", "venv", "--clear", str(VENV)])
        except subprocess.CalledProcessError:
            raise RuntimeError("Could not create .venv. On Debian/Ubuntu: sudo apt install python3-venv")
    requirements = ROOT / "backend" / "library_requirements.txt"
    run_if_changed(VENV / "ready", [requirements], python,
                   [str(python), "-m", "pip", "install", "-r", str(requirements)], ROOT)
    return str(python)


def prepare_website():
    stamps = WEBSITE / "storage" / "framework"
    for folder in ("cache/data", "sessions", "views"):
        (stamps / folder).mkdir(parents=True, exist_ok=True)

    env_file = WEBSITE / ".env"
    if not env_file.exists():
        shutil.copy(WEBSITE / ".env.example", env_file)
    text = env_file.read_text(encoding="utf-8")
    # There is no migration for a cache table, so keep the cache in files.
    env_file.write_text(re.sub(r"(?m)^CACHE_STORE=database", "CACHE_STORE=file", text), encoding="utf-8")

    run_if_changed(stamps / "composer.stamp", [WEBSITE / "composer.lock"], WEBSITE / "vendor" / "autoload.php",
                   [*tool("composer", ""), "install", "--no-interaction"], WEBSITE)
    if not re.search(r"(?m)^APP_KEY=\S+", env_file.read_text(encoding="utf-8")):
        run_command(php_command(["artisan", "key:generate", "--force"]), cwd=WEBSITE)
    run_command(php_command(["artisan", "config:clear"]), cwd=WEBSITE)

    npm = tool("npm", "")
    run_if_changed(stamps / "npm.stamp", [WEBSITE / "package-lock.json"], WEBSITE / "node_modules",
                   [*npm, "ci"], WEBSITE)
    run_if_changed(stamps / "build.stamp",
                   [WEBSITE / "resources", WEBSITE / "vite.config.js", WEBSITE / "package-lock.json"],
                   WEBSITE / "public" / "build" / "manifest.json", [*npm, "run", "build"], WEBSITE)


def port_in_use(port):
    with socket.socket() as probe:
        probe.settimeout(1)
        return probe.connect_ex(("127.0.0.1", port)) == 0


def check_ports(docker):
    for port in (8000, 8001, 8002):
        if port_in_use(port):
            raise RuntimeError(f"Port {port} is already in use. Stop the program using it (maybe an old launch.py).")
    for service, (variable, default) in DB_PORTS.items():
        port = os.environ.setdefault(variable, default)
        ours = run_command([docker, "compose", "-f", str(COMPOSE_FILE), "port", service, "5432"],
                           check=False, capture_output=True).stdout.strip()
        if not ours.endswith(f":{port}") and port_in_use(int(port)):
            raise RuntimeError(f"Port {port} is already in use. Set {variable} to a free port.")


def check_schema(docker):
    for service, user, database, table in (("database", "group12", "unidesk", "desks"),
                                           ("middleman-db", "middleman_user", "middleman", "anonymous_links")):
        found = output_of([docker, "compose", "-f", str(COMPOSE_FILE), "exec", "-T", service,
                           "psql", "-U", user, "-d", database, "-tAc", f"SELECT to_regclass('public.{table}')"])
        if not found:
            raise RuntimeError(
                f"Table '{table}' is missing. To reset the local databases (this DELETES their data), run: "
                "docker compose -f database/docker-compose.yml down -v")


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
        [docker, "compose", "-f", str(COMPOSE_FILE), "exec", "-T", "database", "pg_isready", "-h", "127.0.0.1", "-U", "group12", "-d", "unidesk"],
        [docker, "compose", "-f", str(COMPOSE_FILE), "exec", "-T", "middleman-db", "pg_isready", "-h", "127.0.0.1", "-U", "middleman_user", "-d", "middleman"],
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
        raise RuntimeError("PHP 8.4.1 or newer was not found. Install PHP and ensure 'php' is on PATH.")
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
    check_prerequisites()
    docker = shutil.which("docker")
    if not docker:
        raise RuntimeError("Docker CLI was not found. Install Docker Desktop and ensure 'docker' is on PATH.")
    if not docker_info_ready(docker):
        start_docker_desktop(docker)
    if run_command([docker, "compose", "version"], check=False, capture_output=True).returncode != 0:
        raise RuntimeError("Docker Compose v2 is required ('docker compose').")
    check_ports(docker)
    python = prepare_python()
    prepare_website()

    print("Starting PostgreSQL containers...")
    run_command([
        docker, "compose", "-f", str(COMPOSE_FILE), "up", "-d", "--build",
        "database", "middleman-db",
    ])
    wait_for_databases(docker)
    check_schema(docker)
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
        try:
            run_command(php_command(["artisan", "db:seed", "--force"]), cwd=ROOT / "website")
        except subprocess.CalledProcessError:
            website_database.unlink()  # so the next run seeds again
            raise

    backend = start_process(
        "Flask backend",
        [python, "-u", "main.py"],
        cwd=ROOT / "backend",
    )
    wait_for_http("http://127.0.0.1:8001/api/health", backend, "Flask backend")

    simulator = start_process(
        "WiFi2BLE simulator",
        [
            python, "-u", "main.py", "--port", "8002",
            "--log-level", "CRITICAL",
            "--no-user-simulation", "--desk-collision-chance", "1",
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
    webbrowser.open("http://127.0.0.1:8000")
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