import hashlib
from database_connection import connect_main, connect_middleman

# this is our helper function for moving desks other functions will call it later
def send_move_to_desk(desk_id, target_height_cm):
    return {"desk_id": desk_id, "target_height_cm": target_height_cm}

def pair_desk(data):
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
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

def list_rooms():
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute("SELECT room_id, room_name FROM rooms ORDER BY room_id")
    rows = main_cursor.fetchall()
    main_cursor.close()
    main_connection.close()

    return {
        "rooms": [{"room_id": row[0], "room_name": row[1]} for row in rows]
    }

def get_room_presets(room_id):
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute(
        "SELECT cleaning_up_cm, cleaning_down_cm, pretty_picture_cm FROM room_presets WHERE room_id = %s",
        (room_id,)
    )
    row = main_cursor.fetchone()
    main_cursor.close()
    main_connection.close()

    if row is None:
        return {"error": "room not found"}
    return {
        "room_id": room_id,
        "cleaning_up_cm": row[0],
        "cleaning_down_cm": row[1],
        "pretty_picture_cm": row[2],
    }

def apply_room_preset(data):
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute(
        "SELECT cleaning_up_cm, cleaning_down_cm, pretty_picture_cm FROM room_presets WHERE room_id = %s",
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
        "pretty_picture": preset_row[2]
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

def sync_user(data):
    name = (data.name or "User").strip()
    if " " in name:
        first_name, last_name = name.split(" ", 1)
    else:
        first_name = name
        last_name = name

    email = data.email or f"{data.username}@unidesk.local"
    lookup_email = data.previous_email or f"{data.previous_username}@unidesk.local"
    password_hash = hashlib.sha256((data.password or "").encode()).hexdigest()

    main_connection = connect_main()
    main_cursor = main_connection.cursor()

    main_cursor.execute("SELECT user_id FROM users WHERE email = %s", (lookup_email,))
    row = main_cursor.fetchone()

    if row is None:
        main_cursor.execute(
            "INSERT INTO users (FirstName, LastName, email, password_hash) VALUES (%s, %s, %s, %s) RETURNING user_id",
            (first_name, last_name, email, password_hash),
        )
        user_id = main_cursor.fetchone()[0]
    else:
        user_id = row[0]
        if data.password:
            main_cursor.execute(
                "UPDATE users SET FirstName = %s, LastName = %s, email = %s, password_hash = %s WHERE user_id = %s",
                (first_name, last_name, email, password_hash, user_id),
            )
        else:
            main_cursor.execute(
                "UPDATE users SET FirstName = %s, LastName = %s, email = %s WHERE user_id = %s",
                (first_name, last_name, email, user_id),
            )

    if data.sit_height_cm is not None or data.stand_height_cm is not None:
        main_cursor.execute("SELECT preset_id FROM user_presets WHERE user_id = %s", (user_id,))
        if main_cursor.fetchone() is None:
            main_cursor.execute(
                "INSERT INTO user_presets (user_id, sit_height_cm, stand_height_cm) VALUES (%s, %s, %s)",
                (user_id, data.sit_height_cm, data.stand_height_cm),
            )
        else:
            main_cursor.execute(
                "UPDATE user_presets SET sit_height_cm = %s, stand_height_cm = %s WHERE user_id = %s",
                (data.sit_height_cm, data.stand_height_cm, user_id),
            )

    main_connection.commit()
    main_cursor.close()
    main_connection.close()
    return {"user_id": user_id, "email": email}

def delete_user(identifier):
    email = identifier if "@" in identifier else f"{identifier}@unidesk.local"
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute("DELETE FROM users WHERE email = %s", (email,))
    deleted = main_cursor.rowcount
    main_connection.commit()
    main_cursor.close()
    main_connection.close()
    if deleted == 0:
        return {"error": "user not found"}
    return {"deleted": email}

def sync_desk(data):
    pairing_code = data.room_id * 100 + data.desk_number
    desk_token = f"dsk_{data.room_id}_{data.desk_number}"

    main_connection = connect_main()
    main_cursor = main_connection.cursor()

    main_cursor.execute("SELECT room_id FROM rooms WHERE room_id = %s", (data.room_id,))
    if main_cursor.fetchone() is None:
        main_cursor.execute(
            "INSERT INTO rooms (room_id, room_name) VALUES (%s, %s)",
            (data.room_id, f"Building {data.building} - Floor {data.floor} - Room {data.room_id}"),
        )
        main_cursor.execute(
            "INSERT INTO room_presets (room_id, cleaning_up_cm, cleaning_down_cm, pretty_picture_cm) VALUES (%s, 125, 68, 95)",
            (data.room_id,),
        )

    main_cursor.execute("SELECT desk_id FROM desks WHERE pairing_code = %s", (pairing_code,))
    row = main_cursor.fetchone()
    if row is None:
        main_cursor.execute(
            "INSERT INTO desks (room_id, pairing_code, desk_token) VALUES (%s, %s, %s) RETURNING desk_id",
            (data.room_id, pairing_code, desk_token),
        )
        desk_id = main_cursor.fetchone()[0]
    else:
        desk_id = row[0]

    main_connection.commit()
    main_cursor.close()
    main_connection.close()
    return {"desk_id": desk_id, "room_id": data.room_id, "pairing_code": pairing_code}

def delete_desk(pairing_code):
    main_connection = connect_main()
    main_cursor = main_connection.cursor()
    main_cursor.execute("DELETE FROM desks WHERE pairing_code = %s", (pairing_code,))
    deleted = main_cursor.rowcount
    main_connection.commit()
    main_cursor.close()
    main_connection.close()
    if deleted == 0:
        return {"error": "desk not found"}
    return {"deleted": pairing_code}
