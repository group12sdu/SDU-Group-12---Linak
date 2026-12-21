# This file was generated with AI in order to help us launch the system quicker as mentioned in GenAI usage in Report
import os
import subprocess
import time

if os.system("docker info >/dev/null 2>&1") != 0:
    os.system("open -a Docker")
    while os.system("docker info >/dev/null 2>&1") != 0:
        time.sleep(2)

os.system("docker compose -f database/docker-compose.yml up -d --build")
time.sleep(3)

backend = subprocess.Popen(["python3", "main.py"], cwd="backend")
time.sleep(2)
simulator = subprocess.Popen(["python3", "main.py", "--port", "8002"], cwd="wifi2ble-box-simulator-main/simulator")

if os.path.exists("website/public/hot"):
    os.remove("website/public/hot")

fresh_db = not os.path.exists("website/database/database.sqlite") or os.path.getsize("website/database/database.sqlite") == 0
if fresh_db:
    open("website/database/database.sqlite", "a").close()

os.system("php website/artisan migrate --force")
if fresh_db:
    os.system("php website/artisan db:seed --force")

try:
    os.system("php website/artisan serve --host=127.0.0.1 --port=8000")
finally:
    simulator.terminate()
    backend.terminate()
