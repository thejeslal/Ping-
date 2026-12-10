# PING – Upgrade and Setup Notes

## Technology
This project remains a PHP application using HTML, CSS, JavaScript already present in the project, and MySQL through PDO. No framework or replacement UI has been introduced.

## UI and algorithm preservation
- The original `assets/css/style.css` is unchanged.
- The original `includes/header.php` and `includes/footer.php` are unchanged.
- The original `includes/dsa_classes.php` is unchanged; its linked list, stack, queue, tree, BST, graph, search/sort, greedy assignment and dynamic-programming implementations are retained.
- No DSA Workbench or additional navigation item has been added.

## Functional workflow improvements
- Request creation validates the selected active service and active request type against MySQL before inserting a ticket. Priority weight is calculated using the existing linked-list-backed stack. Ticket numbers use a random suffix protected by the database UNIQUE constraint rather than a race-prone COUNT query.
- Service hierarchy validation uses the existing `ServiceTree` with the live active service catalogue.
- Admin assignment and agent self-acceptance validate active-agent/service qualification using a `SupportGraph` built from the live `agent_services` and `users` tables. Assignment, status changes, and history records are committed together in a transaction.
- The existing FIFO queue, BST/linear search, sorting and greedy assignment pages continue to operate against live MySQL request records.

## Installation
1. Install PHP with PDO MySQL enabled and MySQL/MariaDB.
2. Create/import the database using `setup/ping_db.sql` (database name: `ping_db`).
3. Update host, port, username and password in `config/db.php` for your local MySQL installation.
4. Copy the `ping` folder into the web server document root (for XAMPP, `htdocs/ping`).
5. Open `http://localhost/ping/`.
6. The SQL seed creates `admin@ping.local`. The SQL comment documents the initial password as `admin123`; change it immediately after first login.
7. Create agent accounts and assign supported services in the existing admin agent-management page before assigning tickets.

## Verification
The PHP source was checked with PHP CLI syntax linting during packaging. A live MySQL integration test was not possible in this packaging environment; import the SQL file and test login, service setup, ticket creation, agent acceptance, admin assignment, comments, status changes and reports in your local XAMPP/MySQL environment.