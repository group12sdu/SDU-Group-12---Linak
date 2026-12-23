from flask import Flask, request, jsonify
import hmac
import os
import re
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
    if not expected or request.path == "/api/health" or (request.path == "/api/rooms/preset" and request.method == "GET"):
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

@app.route("/api/desks", methods=["GET"])
def get_desks():
    return jsonify(services.get_all_desks()), 200


@app.route("/api/desks/states", methods=["GET"])
def get_desk_states():
    return jsonify(services.get_all_desk_states()), 200


@app.route("/api/desks", methods=["POST"])
def create_desk():
    data, error = json_body(["desk_id", "building", "floor", "room_id"])
    if error:
        return error
    desk_match = re.fullmatch(r"B(\d+)-F(\d+)-R(\d+)-D(\d+)", data["desk_id"] if isinstance(data["desk_id"], str) else "")
    location = (data["building"], data["floor"], data["room_id"])
    if (desk_match is None
            or any(type(value) is not int or value < 1 for value in location)
            or tuple(int(part) for part in desk_match.groups()[:3]) != location):
        return jsonify({"error": "invalid desk_id or location"}), 400
    result = services.create_desk(data["desk_id"], data["room_id"], data["building"], data["floor"])
    return jsonify(result), 409 if "already exists" in result.get("error", "") else (404 if "error" in result else 201)


@app.route("/api/desks/<desk_id>", methods=["DELETE"])
def delete_desk(desk_id):
    result = services.delete_desk(desk_id)
    return jsonify(result), 404 if "error" in result else 200


@app.route("/api/desks/<desk_id>/position", methods=["PUT"])
def set_desk_position(desk_id):
    data, error = json_body(["target_height_cm"])
    if error:
        return error
    height = data["target_height_cm"]
    if isinstance(height, bool) or not isinstance(height, (int, float)) or not 65 <= height <= 125:
        return jsonify({"error": "target_height_cm must be between 65 and 125"}), 400
    result = services.set_desk_height(desk_id, height)
    return jsonify(result), 404 if "error" in result else 200


@app.route("/api/cleaning/start", methods=["POST"])
def start_cleaning():
    data, error = json_body(["mode"])
    if error:
        return error
    if data["mode"] not in ("cleaning_up", "cleaning_down", "presentation"):
        return jsonify({"error": "mode must be cleaning_up, cleaning_down, or presentation"}), 400
    return jsonify(services.start_cleaning(data["mode"])), 200


@app.route("/api/cleaning/end", methods=["POST"])
def end_cleaning():
    return jsonify(services.end_cleaning()), 200


@app.route("/api/desks/pair", methods=["POST"])
def pair():
    data, error = json_body(["session_secret", "pairing_code"])
    if error:
        return error
    req = models.PairDeskRequest(data["session_secret"], data["pairing_code"], data.get("desk_id"))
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


@app.route("/api/rooms/preset", methods=["GET", "POST"])
def preset():
    if request.method == "GET":
        data = request.args
        if "room_id" not in data or "preset" not in data:
            return jsonify({"error": "missing fields", "fields": [
                field for field in ("room_id", "preset") if field not in data
            ]}), 400
    else:
        data, error = json_body(["room_id", "preset"])
        if error:
            return error

    req = models.RoomPresetRequest(data["room_id"], data["preset"])
    result = services.apply_room_preset(req)
    return jsonify(result), 404 if "error" in result else 200


@app.route("/api/rooms/presets", methods=["GET"])
def get_room_presets():
    return jsonify(services.get_all_room_presets()), 200


@app.route("/api/rooms/<int:room_id>/presets", methods=["PUT"])
def update_room_presets(room_id):
    data, error = json_body(["cleaning_up_cm", "cleaning_down_cm", "presentation_cm"])
    if error:
        return error

    for field in ("cleaning_up_cm", "cleaning_down_cm", "presentation_cm"):
        value = data[field]
        if isinstance(value, bool) or not isinstance(value, int) or not 65 <= value <= 125:
            return jsonify({"error": f"{field} must be an integer between 65 and 125"}), 400

    if data["cleaning_up_cm"] <= data["cleaning_down_cm"]:
        return jsonify({"error": "cleaning_up_cm must be greater than cleaning_down_cm"}), 400

    req = models.RoomPresetUpdate(
        room_id,
        data["cleaning_up_cm"],
        data["cleaning_down_cm"],
        data["presentation_cm"],
    )
    result = services.update_room_presets(req)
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


@app.route("/api/desks/<desk_id>/state", methods=["GET"])
def get_desk_state(desk_id):
    return jsonify(services.get_desk_state(desk_id)), 200


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=8001, debug=True)
