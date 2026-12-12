# This file was co-generated with AI in order to help us launch the system quicker as mentioned in GenAI usage in Report
import os
import time

if os.system("docker info >/dev/null 2>&1") != 0:
    os.system("open -a Docker")
    while os.system("docker info >/dev/null 2>&1") != 0:
        time.sleep(2)

os.system("docker compose -f database/docker-compose.yml up -d --build")

if os.path.exists("website/public/hot"):
    os.remove("website/public/hot")

if not os.path.exists("website/database/database.sqlite"):
    open("website/database/database.sqlite", "a").close()

os.system("php website/artisan migrate --force")
os.system("php website/artisan serve --host=127.0.0.1 --port=8000")
