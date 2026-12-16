from flask import Flask, request, jsonify
import models
import services

app = Flask(__name__)


def read_json(required_fields):
    data = request.get_json(silent=True)
    if not isinstance(data, dict):
        return None, (jsonify({"error": "request body must be valid JSON"}), 400)

    missing = [field for field in required_fields if field not in data]
    if missing:
        return None, (jsonify({"error": "missing required fields", "fields": missing}), 400)

    return data, None


def response_for(result, success_status=200):
    status = 400 if "error" in result else success_status
    return jsonify(result), status


@app.errorhandler(Exception)
def handle_error(e):
    return jsonify({"error": str(e)}), 500


@app.route("/api/health", methods=["GET"])
def health():
    return jsonify({"status": "ok"}), 200


@app.route("/api/desks/pair", methods=["POST"])
def pair():
    data, error = read_json(["session_secret", "pairing_code"])
    if error:
        return error

    req = models.PairDeskRequest(data["session_secret"], data["pairing_code"])
    return response_for(services.pair_desk(req), 201)


@app.route("/api/desks/move", methods=["PUT"])
def move():
    data, error = read_json(["session_secret", "target_height_cm"])
    if error:
        return error

    req = models.DeskMoveRequest(data["session_secret"], data["target_height_cm"])
    return response_for(services.move_desk(req))


@app.route("/api/rooms/preset", methods=["POST"])
def preset():
    data, error = read_json(["room_id", "preset"])
    if error:
        return error

    req = models.RoomPresetRequest(data["room_id"], data["preset"])
    return response_for(services.apply_room_preset(req))


@app.route("/api/users/<int:user_id>/presets", methods=["GET"])
def get_presets(user_id):
    return jsonify(services.get_user_presets(user_id)), 200


@app.route("/api/users/presets", methods=["PUT"])
def update_presets():
    data, error = read_json(["user_id", "sit_height_cm", "stand_height_cm"])
    if error:
        return error

    req = models.UserPresetUpdate(data["user_id"], data["sit_height_cm"], data["stand_height_cm"])
    return response_for(services.update_user_presets(req))


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=8001, debug=True)