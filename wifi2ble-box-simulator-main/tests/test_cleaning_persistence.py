import json
import sys
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch


SIMULATOR_DIRECTORY = Path(__file__).resolve().parents[1] / "simulator"
sys.path.insert(0, str(SIMULATOR_DIRECTORY))

from desk_manager import DeskManager
from users import UserType


class CleaningPersistenceTests(unittest.TestCase):
	def test_start_cleaning_creates_missing_state_directory(self):
		with tempfile.TemporaryDirectory() as temporary_directory:
			state_file = Path(temporary_directory) / "data" / "desks_state.json"
			with patch.object(DeskManager, "STATE_FILE", str(state_file)):
				manager = DeskManager()
				manager.add_desk("desk-1", "Desk 1", "Test", UserType.ACTIVE)

				self.assertTrue(manager.start_cleaning(1200))
				self.assertTrue(state_file.is_file())
				saved_state = json.loads(state_file.read_text(encoding="utf-8"))
				self.assertEqual(saved_state["cleaning_target_position_mm"], 1200)
				self.assertEqual(saved_state["cleaning_previous_positions"]["desk-1"], 680)

				self.assertTrue(manager.end_cleaning())
				saved_state = json.loads(state_file.read_text(encoding="utf-8"))
				self.assertIsNone(saved_state["cleaning_target_position_mm"])
				self.assertEqual(saved_state["cleaning_previous_positions"], {})

	def test_launch_collision_and_poweroff_settings_override_saved_values(self):
		with tempfile.TemporaryDirectory() as temporary_directory:
			state_file = Path(temporary_directory) / "data" / "desks_state.json"
			with patch.object(DeskManager, "STATE_FILE", str(state_file)):
				saved_manager = DeskManager(collision_chance=0.03, poweroff_chance=0.03)
				saved_manager.add_desk("desk-1", "Desk 1", "Test", UserType.ACTIVE)
				saved_manager.save_state()

				current_state = json.loads(state_file.read_text(encoding="utf-8"))
				current_state["collision_chance"] = 0.03
				current_state["poweroff_chance"] = 0.03
				state_file.write_text(json.dumps(current_state), encoding="utf-8")

				manager = DeskManager(collision_chance=0, poweroff_chance=0)

				self.assertEqual(manager.collision_chance, 0)
				self.assertEqual(manager.poweroff_chance, 0)
				self.assertEqual(manager.desks["desk-1"].collision_chance, 0)


if __name__ == "__main__":
	unittest.main()
