# Desk backend API

The Flask backend is the control plane for desk records and simulator operations. It connects to PostgreSQL and the WiFi2BLE simulator; Laravel calls it using `DESK_BACKEND_URL` and, when configured, `DESK_BACKEND_TOKEN`.

## Website data ownership

- PostgreSQL/backend owns physical desk IDs, room assignments, pairing records, and commands sent to the simulator.
- The website's SQLite desk rows retain display/location fields and a last-known height cache. Admin create, height, and delete operations are sent to Flask first; a failed backend operation is shown as an error and does not report website success.
- Website employee login accounts, passwords, and personal height presets remain website-owned. Credentials are not copied to PostgreSQL. Personal presets are sent as movement targets when a paired desk is commanded.
- Cleaning schedule/settings remain in the website. Starting or ending cleaning calls the backend/simulator; the local cleaning state changes only after the backend accepts the operation.

## Routes

| Method | Route | Purpose |
|---|---|---|
| `GET` | `/api/desks` | List PostgreSQL desk records for simulator startup. |
| `GET` | `/api/desks/states` | Read all live simulator states for website desk views. |
| `POST` | `/api/desks` | Provision a desk in PostgreSQL and the simulator. Requires `desk_id`, `building`, `floor`, and `room_id`; the ID and location must agree with an existing PostgreSQL room. |
| `DELETE` | `/api/desks/<desk_id>` | Remove the desk from PostgreSQL, pairing links, and simulator. |
| `PUT` | `/api/desks/<desk_id>/position` | Set an admin-selected target height in centimetres. |
| `POST` | `/api/cleaning/start` | Move all simulator desks to `target_height_cm` and save their prior targets. |
| `POST` | `/api/cleaning/end` | Restore the saved targets. |

When `DESK_BACKEND_TOKEN` is configured, send it as `Authorization: Bearer <token>` for every route except `/api/health`. Simulator requests use the simulator API key configured in `backend/services.py` or `SIMULATOR_API_KEY`.
