import os
import json
import urllib.error
import urllib.request
import secrets
from database_connection import connect_main, connect_middleman
from psycopg2.extras import RealDictCursor

SIMULATOR_URL = os.getenv("SIMULATOR_URL", "http://127.0.0.1:8002")
SIMULATOR_API_KEY = os.getenv("SIMULATOR_API_KEY", "E9Y2LxT4g1hQZ7aD8nR3mWx5P0qK6pV7")

# this is our helper function for moving desks other functions will call it later
def send_move_to_desk(desk_id, target_height_cm):

    sim_desk_id = str(desk_id)

    position_mm = int(target_height_cm * 10)
    move_url = f"{SIMULATOR_URL}/api/v2/{SIMULATOR_API_KEY}/desks/{sim_desk_id}/state"
    body = json.dumps({"position_mm": position_mm}).encode("utf-8")
    req = urllib.request.Request(move_url, data=body, method="PUT")
    req.add_header("Content-Type", "application/json")

    with urllib.request.urlopen(req, timeout=5) as response:
        response.read()

    return {
        "desk_id": desk_id,
        "simulator_desk_id": sim_desk_id,
        "target_height_cm": target_height_cm,
        "position_mm": position_mm
    }

def pair_desk(data):
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    if data.desk_id:
        main_cursor.execute("SELECT desk_token FROM desks WHERE pairing_code = %s AND desk_id = %s", (data.pairing_code, data.desk_id))
    else:
        main_cursor.execute("SELECT desk_token FROM desks WHERE pairing_code = %s", (data.pairing_code,))
    desk_row = main_cursor.fetchone()
    main_cursor.close()
    main_connection.close()

    if desk_row is None:
        return {"error": "wrong pairing code"}

    desk_token = desk_row[0]

    middleman_connection = connect_middleman()
    middleman_cursor = middleman_connection.cursor()

    # Replace any previous pairing for this session or desk.
    middleman_cursor.execute(
        "DELETE FROM anonymous_links WHERE session_hash = %s OR desk_token = %s",
        (data.session_secret, desk_token),
    )
    middleman_cursor.execute(
        "INSERT INTO anonymous_links (session_hash, desk_token, expires_at) VALUES (%s, %s, NOW() + INTERVAL '8 hours')",
        (data.session_secret, desk_token)
    )
    middleman_connection.commit()
    middleman_cursor.close()
    middleman_connection.close()
    return {"pairing_code": data.pairing_code}

def move_desk(data):
    middleman_connection = connect_middleman()
    middleman_cursor = middleman_connection.cursor()
    
    # I added expires_at > NOW() here so expired sessions cant move the desk anymore
    middleman_cursor.execute(
        "SELECT desk_token FROM anonymous_links WHERE session_hash = %s AND expires_at > NOW()",
        (data.session_secret,)
    )
    link_row = middleman_cursor.fetchone()
    middleman_cursor.close()
    middleman_connection.close()

    if link_row is None:
        return {"error": "not paired"}

    desk_token = link_row[0]

    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute("SELECT desk_id FROM desks WHERE desk_token = %s", (desk_token,))
    desk_row = main_cursor.fetchone()
    main_cursor.close()
    main_connection.close()

    if desk_row is None:
        return {"error": "desk not found"}

    return send_move_to_desk(desk_row[0], data.target_height_cm)

def apply_room_preset(data):
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute(
        "SELECT cleaning_up_cm, cleaning_down_cm, presentation_cm FROM room_presets WHERE room_id = %s",
        (data.room_id,)
    )
    preset_row = main_cursor.fetchone()

    if preset_row is None:
        main_cursor.close()
        main_connection.close()
        return {"error": "room not found"}

    # I mapped teh preset name to column value and loop all desks in room through the same move helper
    preset_heights = {
        "cleaning_up": preset_row[0],
        "cleaning_down": preset_row[1],
        "presentation": preset_row[2]
    }
    if data.preset not in preset_heights:
        main_cursor.close()
        main_connection.close()
        return {"error": "invalid preset"}

    target_height = preset_heights[data.preset]

    main_cursor.execute("SELECT desk_id FROM desks WHERE room_id = %s", (data.room_id,))
    desk_rows = main_cursor.fetchall()
    main_cursor.close()
    main_connection.close()

    moved_desks = []
    for row in desk_rows:
        moved_desks.append(send_move_to_desk(row[0], target_height))

    return {
        "room_id": data.room_id,
        "preset": data.preset,
        "moved_desks": moved_desks
    }

def get_all_room_presets():
    main_connection = connect_main()
    main_cursor = main_connection.cursor(cursor_factory=RealDictCursor)
    main_cursor.execute(
        "SELECT room_id, room_name, cleaning_up_cm, cleaning_down_cm, presentation_cm "
        "FROM rooms JOIN room_presets USING (room_id) ORDER BY room_id"
    )
    rooms = [dict(room) for room in main_cursor.fetchall()]
    main_cursor.close()
    main_connection.close()
    return rooms

def update_room_presets(data):
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute(
        "UPDATE room_presets SET cleaning_up_cm = %s, cleaning_down_cm = %s, presentation_cm = %s WHERE room_id = %s",
        (data.cleaning_up_cm, data.cleaning_down_cm, data.presentation_cm, data.room_id)
    )

    if main_cursor.rowcount == 0:
        main_cursor.close()
        main_connection.close()
        return {"error": "room not found"}

    main_connection.commit()
    main_cursor.close()
    main_connection.close()
    return {"room_id": data.room_id}

def get_user_presets(user_id):
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute("SELECT sit_height_cm, stand_height_cm FROM user_presets WHERE user_id = %s", (user_id,))
    preset_row = main_cursor.fetchone()
    main_cursor.close()
    main_connection.close()

    if preset_row is None:
        return {"error": "user not found"}
    return {
        "user_id": user_id,
        "sit_height_cm": preset_row[0],
        "stand_height_cm": preset_row[1]
    }

def update_user_presets(data):
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute(
        "UPDATE user_presets SET sit_height_cm = %s, stand_height_cm = %s WHERE user_id = %s",
        (data.sit_height_cm, data.stand_height_cm, data.user_id)
    )
    
    # I check rowcount here so if the user doesnt exist it wont pretend it updated
    if main_cursor.rowcount == 0:
        main_cursor.close()
        main_connection.close()
        return {"error": "user not found"}

    main_connection.commit()
    main_cursor.close()
    main_connection.close()
    return {"user_id": data.user_id}

# This should GET all desks from the database
def get_all_desks():
    conn = connect_main()

    try:
        with conn.cursor(cursor_factory=RealDictCursor) as cursor:
            cursor.execute("SELECT desk_id, room_id FROM desks")
            desks = cursor.fetchall()

        return [dict(desk) for desk in desks]

    finally:
        conn.close()


def simulator_request(path, method="GET", payload=None):
    url = f"{SIMULATOR_URL}/api/v2/{SIMULATOR_API_KEY}/{path.lstrip('/')}"
    body = None if payload is None else json.dumps(payload).encode("utf-8")
    req = urllib.request.Request(url, data=body, method=method)
    if body is not None:
        req.add_header("Content-Type", "application/json")
    with urllib.request.urlopen(req, timeout=5) as response:
        response_body = response.read()
        return json.loads(response_body.decode("utf-8")) if response_body else {}


def get_all_desk_states():
    desks = simulator_request("desks/state")
    return {
        desk_id: {
            "current_height_cm": desk_data["state"]["position_mm"] / 10,
            "speed_mms": desk_data["state"]["speed_mms"],
            "status": desk_data["state"]["status"],
            "availability": desk_data["availability"],
            "is_anti_collision": desk_data["state"]["isAntiCollision"],
            "usage": desk_data["usage"],
            "errors": desk_data["lastErrors"],
        }
        for desk_id, desk_data in desks.items()
    }


def create_desk(desk_id, room_id, building, floor):
    connection = connect_main()
    try:
        with connection.cursor() as cursor:
            cursor.execute("SELECT room_name FROM rooms WHERE room_id = %s", (room_id,))
            room_row = cursor.fetchone()
            if room_row is None:
                return {"error": "room not found"}
            if room_row[0] != f"Building {building} - Floor {floor} - Room {room_id}":
                return {"error": "desk location does not match the backend room"}
            cursor.execute("SELECT 1 FROM desks WHERE desk_id = %s", (desk_id,))
            if cursor.fetchone() is not None:
                return {"error": "desk already exists"}

        simulator_request("desks", "POST", {"desk_id": desk_id})
        try:
            with connection.cursor() as cursor:
                cursor.execute(
                    "INSERT INTO desks (desk_id, room_id, pairing_code, desk_token) VALUES (%s, %s, %s, %s)",
                    (desk_id, room_id, secrets.randbelow(900000) + 100000, secrets.token_hex(16)),
                )
            connection.commit()
        except Exception:
            simulator_request(f"desks/{desk_id}", "DELETE")
            connection.rollback()
            raise
        return {"desk_id": desk_id}
    finally:
        connection.close()


def delete_desk(desk_id):
    connection = connect_main()
    middleman_connection = connect_middleman()
    simulator_removed = False
    try:
        with connection.cursor() as cursor:
            cursor.execute("SELECT desk_token FROM desks WHERE desk_id = %s", (desk_id,))
            row = cursor.fetchone()
        if row is None:
            return {"error": "desk not found"}

        simulator_request(f"desks/{desk_id}", "DELETE")
        simulator_removed = True
        with connection.cursor() as cursor:
            cursor.execute("DELETE FROM desks WHERE desk_id = %s", (desk_id,))
        with middleman_connection.cursor() as cursor:
            cursor.execute("DELETE FROM anonymous_links WHERE desk_token = %s", (row[0],))
        connection.commit()
        middleman_connection.commit()
        return {"desk_id": desk_id}
    except Exception:
        connection.rollback()
        middleman_connection.rollback()
        if simulator_removed:
            simulator_request("desks", "POST", {"desk_id": desk_id})
        raise
    finally:
        connection.close()
        middleman_connection.close()


def set_desk_height(desk_id, target_height_cm):
    return send_move_to_desk(desk_id, target_height_cm)


def start_cleaning(mode):
    column = {"cleaning_up": "cleaning_up_cm", "cleaning_down": "cleaning_down_cm", "presentation": "presentation_cm"}[mode]
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute(f"SELECT desk_id, {column} FROM desks JOIN room_presets USING (room_id) WHERE {column} IS NOT NULL")
    desk_heights = main_cursor.fetchall()
    main_cursor.close()
    main_connection.close()

    heights = [height_cm for _, height_cm in desk_heights]
    default_mm = max(set(heights), key=heights.count) * 10 if heights else 1200
    already_active = False
    try:
        result = simulator_request("cleaning/start", "POST", {"position_mm": default_mm})
    except urllib.error.HTTPError as error:
        if error.code != 409:
            raise
        already_active = True
        result = {"status": "active"}

    for desk_id, height_cm in desk_heights:
        if already_active or height_cm * 10 != default_mm:
            try:
                send_move_to_desk(desk_id, height_cm)
            except urllib.error.HTTPError as error:
                if error.code != 404:
                    raise
    return result


def end_cleaning():
    try:
        result = simulator_request("cleaning/end", "POST", {})
    except urllib.error.HTTPError as error:
        if error.code != 409:
            raise
        result = {"status": "inactive"}

    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute("SELECT desk_id, presentation_cm FROM desks JOIN room_presets USING (room_id) WHERE presentation_cm IS NOT NULL")
    desk_heights = main_cursor.fetchall()
    main_cursor.close()
    main_connection.close()

    for desk_id, height_cm in desk_heights:
        try:
            send_move_to_desk(desk_id, height_cm)
        except urllib.error.HTTPError as error:
            if error.code != 404:
                raise
    return result


def get_desk_state(desk_id):
    desk_data = simulator_request(f"desks/{desk_id}")
    state = desk_data["state"]
    return {
        "desk_id": desk_id,
        "current_height_cm": state["position_mm"] / 10,
        "speed_mms": state["speed_mms"],
        "status": state["status"],
        "is_anti_collision": state["isAntiCollision"],
        "usage": desk_data["usage"],
        "errors": desk_data["lastErrors"],
    }
