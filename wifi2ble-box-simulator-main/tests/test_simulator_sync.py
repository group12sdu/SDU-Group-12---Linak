import sys
import unittest
from pathlib import Path
from unittest.mock import Mock


SIMULATOR_DIRECTORY = Path(__file__).resolve().parents[1] / "simulator"
sys.path.insert(0, str(SIMULATOR_DIRECTORY))

from main import synchronize_desks


class SimulatorDeskSynchronizationTests(unittest.TestCase):
	def test_synchronization_adds_database_desks_and_removes_stale_desks(self):
		desk_manager = Mock()
		desk_manager.desks = {"stale-desk": object()}

		def add_desk(desk_id, name, manufacturer, user_type):
			desk_manager.desks[desk_id] = object()
			return True

		def remove_desk(desk_id):
			desk_manager.desks.pop(desk_id)

		desk_manager.add_desk.side_effect = add_desk
		desk_manager.remove_desk.side_effect = remove_desk

		synchronized_count = synchronize_desks(
			desk_manager,
			[{"desk_id": "desk-1"}, {"desk_id": "desk-2"}],
		)

		self.assertEqual(synchronized_count, 2)
		self.assertEqual(set(desk_manager.desks), {"desk-1", "desk-2"})
		desk_manager.remove_desk.assert_called_once_with("stale-desk")
		self.assertEqual(desk_manager.add_desk.call_count, 2)

	def test_synchronization_fails_when_a_database_desk_cannot_be_added(self):
		desk_manager = Mock()
		desk_manager.desks = {}
		desk_manager.add_desk.return_value = False

		with self.assertRaisesRegex(RuntimeError, "desk-1"):
			synchronize_desks(desk_manager, [{"desk_id": "desk-1"}])

	def test_existing_database_desk_is_not_added_twice(self):
		desk_manager = Mock()
		desk_manager.desks = {"desk-1": object()}

		synchronized_count = synchronize_desks(
			desk_manager,
			[{"desk_id": "desk-1"}],
		)

		self.assertEqual(synchronized_count, 1)
		desk_manager.add_desk.assert_not_called()
		desk_manager.remove_desk.assert_not_called()


if __name__ == "__main__":
	unittest.main()
