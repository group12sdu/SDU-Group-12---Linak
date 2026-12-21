import os
import unittest
from unittest.mock import patch

import main


class RoomPresetRouteTests(unittest.TestCase):
	def setUp(self):
		self.client = main.app.test_client()

	@patch.dict(os.environ, {"DESK_BACKEND_TOKEN": ""})
	@patch("main.services.apply_room_preset", return_value={"preset": "presentation"})
	def test_pico_get_request_applies_room_preset(self, apply_room_preset):
		response = self.client.get(
			"/api/rooms/preset",
			query_string={"room_id": "R203", "preset": "presentation"},
		)

		self.assertEqual(response.status_code, 200)
		apply_room_preset.assert_called_once()
		request = apply_room_preset.call_args.args[0]
		self.assertEqual(request.room_id, "R203")
		self.assertEqual(request.preset, "presentation")

	@patch.dict(os.environ, {"DESK_BACKEND_TOKEN": ""})
	@patch("main.services.apply_room_preset", return_value={"preset": "presentation"})
	def test_post_request_remains_supported(self, apply_room_preset):
		response = self.client.post(
			"/api/rooms/preset",
			json={"room_id": "R203", "preset": "presentation"},
		)

		self.assertEqual(response.status_code, 200)
		apply_room_preset.assert_called_once()

	@patch.dict(os.environ, {"DESK_BACKEND_TOKEN": ""})
	def test_pico_get_request_requires_both_parameters(self):
		response = self.client.get("/api/rooms/preset?room_id=R203")

		self.assertEqual(response.status_code, 400)
		self.assertEqual(response.json["fields"], ["preset"])

	@patch.dict(os.environ, {"DESK_BACKEND_TOKEN": "test-token"})
	@patch("main.services.apply_room_preset")
	def test_configured_backend_token_still_protects_pico_route(self, apply_room_preset):
		response = self.client.get(
			"/api/rooms/preset",
			query_string={"room_id": "R203", "preset": "presentation"},
		)

		self.assertEqual(response.status_code, 401)
		apply_room_preset.assert_not_called()


if __name__ == "__main__":
	unittest.main()
