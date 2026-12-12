import os
import psycopg2

def connect_main():
    return psycopg2.connect(
        host=os.getenv("MAIN_DB_HOST", "localhost"),
        port=os.getenv("MAIN_DB_PORT", "5432"),
        dbname=os.getenv("MAIN_DB_NAME", "unidesk"),
        user=os.getenv("MAIN_DB_USER", "group12"),
        password=os.getenv("MAIN_DB_PASSWORD", "thecakegroup"),
    )

def connect_middleman():
    return psycopg2.connect(
        host=os.getenv("MIDDLEMAN_DB_HOST", "localhost"),
        port=os.getenv("MIDDLEMAN_DB_PORT", "5433"),
        dbname=os.getenv("MIDDLEMAN_DB_NAME", "middleman"),
        user=os.getenv("MIDDLEMAN_DB_USER", "middleman_user"),
        password=os.getenv("MIDDLEMAN_DB_PASSWORD", "middleman_secret"),
    )
