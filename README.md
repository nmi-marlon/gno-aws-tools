# GNO Tools

A lightweight PHP admin utility for working with AWS SQS queues and AWS Systems Manager Parameter Store from a local browser UI.

The app is intentionally small: it uses plain PHP endpoints, a JSON connection file, Bootstrap, and jQuery. There is no framework build step.

## Features

- Queue health dashboard for SQS queues
- SQS queue browsing with optional prefix filtering
- SQS queue attributes, message receive, send, delete, and purge actions
- SSM Parameter Store browse, read, save, and delete actions
- Local connection manager for SQS and SSM credentials
- AWS Signature Version 4 request signing implemented in PHP

## Project Structure

```text
.
|-- api.php             # AWS SQS and SSM API actions
|-- assets/
|   `-- connections.json # Local connection storage
|-- connections.php     # Saves, lists, and deletes local connection profiles
|-- index.php           # Browser UI
`-- README.md
```

## Requirements

- PHP with `file_get_contents` URL wrappers enabled
- PHP JSON and SimpleXML extensions
- A local PHP server such as Laragon, Apache, Nginx, or `php -S`
- Browser access to the Bootstrap and jQuery CDN URLs used by `index.php`
- AWS credentials with the permissions needed for the SQS and SSM actions you use

## Local Setup

From the project root, serve the app with any PHP-capable server.

Using PHP's built-in server:

```bash
php -S localhost:8000
```

Then open:

```text
http://localhost:8000
```

Using Laragon, place the folder under Laragon's web root and open the matching local site URL.

## Connections

Connections are managed from the `Connections` tab in the UI and stored in `assets/connections.json`.

Each connection includes:

- `label`: Friendly display name
- `key`: AWS access key
- `secret`: AWS secret key
- `region`: AWS region, for example `ap-southeast-1`
- `url`: Optional default endpoint or queue URL
- `queue_filter`: Optional SQS queue-name contains filter, using comma-separated or line-separated values such as `gno_, _test`

Important: `assets/connections.json` stores AWS credentials in plain text. Keep this app local, restrict filesystem access, and do not commit real credentials to source control.

Saved access keys and secrets are hidden from the browser by default. When editing an existing connection, leave the Access Key and Secret Key fields blank to keep the saved values.

To temporarily reveal saved credentials in the Connections manager:

1. Create a local file named `assets/.allow-secret-reveal`.
2. Open the app with `?show_secrets=1` in the URL.
3. Delete `assets/.allow-secret-reveal` when finished.

The reveal flag file is ignored by Git.

## SQS Usage

1. Open the `Connections` tab and add an SQS connection.
2. Optionally set `Queue name contains` on the SQS connection to show only matching queues in the Dashboard and SQS tabs.
3. Open the `Dashboard` tab to scan queues and review queue health.
4. Open the `SQS` tab to list queues, inspect attributes, receive messages, send a message, delete a received message, or purge a queue.

The dashboard marks queues as:

- `Healthy`: No backlog or low message age
- `Warning`: Messages or message age are building up
- `Critical`: Large backlog or stale messages

## SSM Usage

1. Open the `Connections` tab and add an SSM connection.
2. Open the `SSM` tab.
3. Enter a parameter path and browse parameters.
4. Select a parameter to load it, then read, save, or delete as needed.

Supported parameter types are:

- `String`
- `StringList`
- `SecureString`

## API Endpoints

### `connections.php`

Accepts `GET` or `POST` parameters.

| Action | Required fields | Description |
| --- | --- | --- |
| `list` | none | Returns all saved connections |
| `save` | `service`, `label`, `key`, `secret`, `region` | Creates or updates a connection |
| `delete` | `service`, `id` | Deletes a connection |

`service` must be `sqs` or `ssm`.

### `api.php`

Common fields:

- `service`: `sqs` or `ssm`
- `action`: Action name
- `conn_id`: Saved connection ID

SQS actions:

| Action | Additional fields | Description |
| --- | --- | --- |
| `list_queues` | `prefix` optional | Lists queues |
| `get_attributes` | `queue_url` | Reads queue attributes |
| `receive_messages` | `queue_url` | Receives up to 10 messages |
| `send_message` | `queue_url`, `message` | Sends a message |
| `delete_message` | `queue_url`, `receipt_handle` | Deletes a received message |
| `purge` | `queue_url` | Purges all queue messages |

SSM actions:

| Action | Additional fields | Description |
| --- | --- | --- |
| `list_parameters` | `path` | Lists parameters by path |
| `get_parameter` | `name` | Reads one parameter with decryption |
| `put_parameter` | `name`, `value`, `type` | Creates or updates a parameter |
| `delete_parameter` | `name` | Deletes one parameter |

## Security Notes

- Run this tool only in a trusted local environment.
- Use least-privilege AWS IAM credentials.
- Avoid using production credentials unless absolutely necessary.
- `PurgeQueue`, `DeleteMessage`, and SSM delete/save operations change AWS resources.
- Consider adding web-server authentication before exposing this tool beyond localhost.

## Troubleshooting

- If AWS calls fail, confirm the connection region, access key, secret key, and IAM permissions.
- If queue lists are empty, confirm the selected AWS region and optional prefix filter.
- If the UI does not style correctly, confirm the browser can reach the Bootstrap and jQuery CDN assets.
- If API responses are hard to read, check the response panel at the bottom of each tool tab.
