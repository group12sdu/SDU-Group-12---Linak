from flask import Flask, request, jsonify
import hmac
import os
import models
import services


def load_environment_file():
    environment_file = os.path.join(os.path.dirname(__file__), '.env')
    if not os.path.isfile(environment_file):
        return

    with open(environment_file, encoding='utf-8') as file:
        for line in file:
            line = line.strip()
            if not line or line.startswith('#') or '=' not in line:
                continue
            key, value = line.split('=', 1)
            os.environ.setdefault(key.strip(), value.strip().strip('"\''))


load_environment_file()
app = Flask(__name__)


@app.before_request
def authorize_backend_request():
    expected = os.getenv("DESK_BACKEND_TOKEN")
    if not expected or request.path == "/api/health" or request.path.startswith("/api/rooms"):
        return None

    supplied = request.headers.get("Authorization", "")
    if not hmac.compare_digest(supplied, f"Bearer {expected}"):
        return jsonify({"error": "unauthorized"}), 401

    return None


def json_body(required_fields):
    data = request.get_json(silent=True)
    if not isinstance(data, dict):
        return None, (jsonify({"error": "JSON request body required"}), 400)

    missing = [field for field in required_fields if field not in data]
    if missing:
        return None, (jsonify({"error": "missing fields", "fields": missing}), 400)

    return data, None


@app.errorhandler(Exception)
def handle_error(e):
    return jsonify({"error": str(e)}), 500


@app.route("/api/health", methods=["GET"])
def health():
    return jsonify({"status": "ok"}), 200


@app.route("/api/desks/pair", methods=["POST"])
def pair():
    data, error = json_body(["session_secret", "pairing_code"])
    if error:
        return error
    req = models.PairDeskRequest(data["session_secret"], data["pairing_code"])
    result = services.pair_desk(req)
    return jsonify(result), 404 if "error" in result else 201


@app.route("/api/desks/move", methods=["PUT"])
def move():
    data, error = json_body(["session_secret", "target_height_cm"])
    if error:
        return error
    req = models.DeskMoveRequest(data["session_secret"], data["target_height_cm"])
    result = services.move_desk(req)
    return jsonify(result), 404 if "error" in result else 200


@app.route("/api/rooms", methods=["GET"])
def get_rooms():
    return jsonify(services.list_rooms()), 200


@app.route("/api/rooms/<int:room_id>/presets", methods=["GET"])
def get_room_presets(room_id):
    result = services.get_room_presets(room_id)
    return jsonify(result), 404 if "error" in result else 200


@app.route("/api/rooms/preset", methods=["GET", "POST"])
def preset():
    if request.method == "GET":
        room_id = request.args.get("room_id", type=int)
        preset_name = request.args.get("preset")
        if room_id is None or not preset_name:
            return jsonify({"error": "room_id and preset are required"}), 400
        req = models.RoomPresetRequest(room_id, preset_name)
    else:
        data, error = json_body(["room_id", "preset"])
        if error:
            return error
        req = models.RoomPresetRequest(data["room_id"], data["preset"])
    result = services.apply_room_preset(req)
    return jsonify(result), 404 if "error" in result else 200


@app.route("/api/users/<int:user_id>/presets", methods=["GET"])
def get_presets(user_id):
    return jsonify(services.get_user_presets(user_id)), 200


@app.route("/api/users/presets", methods=["PUT"])
def update_presets():
    data, error = json_body(["user_id", "sit_height_cm", "stand_height_cm"])
    if error:
        return error
    req = models.UserPresetUpdate(data["user_id"], data["sit_height_cm"], data["stand_height_cm"])
    result = services.update_user_presets(req)
    return jsonify(result), 404 if "error" in result else 200


@app.route("/api/users", methods=["POST"])
def sync_user():
    data, error = json_body(["username", "name"])
    if error:
        return error
    req = models.UserSyncRequest(
        username=data["username"],
        name=data["name"],
        password=data.get("password"),
        sit_height_cm=data.get("sit_height_cm"),
        stand_height_cm=data.get("stand_height_cm"),
        previous_username=data.get("previous_username"),
        email=data.get("email"),
        previous_email=data.get("previous_email"),
    )
    return jsonify(services.sync_user(req)), 200


@app.route("/api/users/<username>", methods=["DELETE"])
def remove_user(username):
    result = services.delete_user(username)
    return jsonify(result), 404 if "error" in result else 200


@app.route("/api/desks", methods=["POST"])
def sync_desk():
    data, error = json_body(["room_id", "desk_number"])
    if error:
        return error
    req = models.DeskSyncRequest(
        room_id=data["room_id"],
        desk_number=data["desk_number"],
        building=data.get("building", 1),
        floor=data.get("floor", 1),
    )
    return jsonify(services.sync_desk(req)), 200


@app.route("/api/desks/<int:pairing_code>", methods=["DELETE"])
def remove_desk(pairing_code):
    result = services.delete_desk(pairing_code)
    return jsonify(result), 404 if "error" in result else 200


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=8001, debug=True)
