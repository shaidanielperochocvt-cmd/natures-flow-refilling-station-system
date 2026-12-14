# Nature's Flow Water Refilling Station

A web-based order and delivery management system made with **core PHP** and MySQL. It follows the student's System Analysis and Design SRS for Nature's Flow Water Refilling Station in Pasong Buaya, Imus City.

## Main user roles

- **Customer:** register and sign in, view products, place a delivery order, cancel a pending order, submit a GCash payment, view verified payment receipts, update their profile, and check borrowed containers.
- **Delivery Rider:** sign in, see only assigned deliveries, update delivery status, record borrowed/returned containers, and record cash collected for assigned deliveries.
- **Administrator:** manage rider accounts, product details and stock, confirm/reject orders, add walk-in orders, assign riders, verify GCash payments, record cash payments, track containers, and view reports.

## Technology

- PHP 8.1 or later (core PHP; no Laravel or other framework)
- MySQL 8.0 or MariaDB 10.5+
- PDO MySQL extension enabled
- Apache (XAMPP is suitable)
- HTML, CSS, and small vanilla JavaScript helpers

No Composer packages or external JavaScript libraries are required.

The `docs/screenshots/` folder contains illustrative interface previews used in the final-exam documentation. They show the planned page layout and example records; they are not live captures from a running database.

## Installation using XAMPP

1. Install and open XAMPP. Start **Apache** and **MySQL**.
2. Copy the `natures-flow-app` folder into `C:\xampp\htdocs\`.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database/schema.sql`. It creates the `natures_flow` database and its seven tables: `users`, `products`, `orders`, `order_items`, `deliveries`, `payments`, and `container_logs`.
5. Check the database connection values in `app/config.php`. The defaults are host `127.0.0.1`, database `natures_flow`, username `root`, and an empty password. Change these values if your MySQL setup is different.
6. Open a terminal in the project folder and run:

   ```bash
   php scripts/seed.php
   ```

   This creates sample accounts and products. Run the command once; it uses `INSERT IGNORE` / existence checks so rerunning it will not add duplicates.
7. Open `http://localhost/natures-flow-app/public/` in your browser. For a production deployment, point the Apache document root to the project's `public` folder so that the `app`, `database`, and `scripts` folders are not web-accessible.

## Sample login accounts

| Role | Mobile number | Password |
|---|---|---|
| Administrator | `09170000001` | `Admin@123` |
| Delivery Rider | `09170000002` | `Rider@123` |
| Customer | `09170000003` | `Customer@123` |

Change the sample passwords before using the application with real customer information. Customer accounts can also be created through the registration page.

## Important notes about the business rules

- Customer mobile numbers must be 11 digits and start with `09`; passwords must contain at least 8 characters.
- Customer product quantities are limited to 1–50 pieces for each selected product.
- A delivery date in the past is not accepted.
- Only pending customer orders can be cancelled.
- The administrator confirms or rejects pending orders. Tracked stock is deducted when an order is confirmed or when a walk-in order is saved. Water refill products can be configured without stock tracking.
- Only confirmed delivery orders can be assigned to active riders. Riders can update their own assigned deliveries only.
- Failed deliveries need a reason and return the order to Confirmed so it can be assigned again.
- GCash reference numbers must be unique. GCash payments are pending verification until the administrator approves or rejects them.
- Cash payments entered by a rider or administrator are stored as Verified. Verified payments reduce the balance; pending or rejected payments do not.
- A customer can only see their own account, orders, payments, receipts, and container history.
- All state-changing forms use CSRF tokens. Passwords use PHP `password_hash()` / `password_verify()`, and database operations use PDO prepared statements.

## Project structure

```text
natures-flow-app/
├── app/
│   ├── actions.php          # POST actions and server-side business rules
│   ├── auth.php             # login state and role-based access checks
│   ├── bootstrap.php        # shared setup and session security
│   ├── config.php           # database and application configuration
│   ├── db.php               # PDO MySQL connection
│   ├── helpers.php          # escaping, CSRF, URL, and formatting helpers
│   ├── partials/            # shared page layouts
│   └── views/               # role dashboards and module pages
├── database/schema.sql     # MySQL database schema
├── docs/screenshots/       # illustrative role and module interface previews
├── public/
│   ├── assets/app.css      # responsive styling
│   ├── assets/app.js       # client-side order form validation and total
│   └── index.php           # front controller
├── scripts/seed.php        # creates sample accounts and products
└── README.md
```

## Client-side and server-side example

The product order form in `app/views/products.php` collects item quantities and delivery details. `public/assets/app.js` updates the estimated order total in the browser and checks that at least one product is selected. The browser then submits the form to `public/index.php`; `app/actions.php` runs the `create_order` action, checks the logged-in Customer role and CSRF token, validates every product and quantity again, recalculates the total from the database prices, and saves the order and order items in a database transaction. The server is the final authority; changing browser values cannot bypass the PHP validation.

## Testing checklist

1. Sign in using each sample account and confirm that the navigation matches that role.
2. Register a new customer and sign in.
3. As customer, submit an order. Confirm that the order appears as Pending.
4. As administrator, confirm the order and assign an active rider.
5. As rider, set the delivery to Out for Delivery and then Delivered. Check that the order becomes Completed.
6. Submit a GCash payment as the customer, verify it as the administrator, and open the generated receipt.
7. Record a cash payment, then test borrowed and returned container records.
8. Review the administrator reports and test the Print / Save PDF button.

## GitHub publishing

The repository has not been published from this environment because a GitHub account/repository connection was not provided. To publish the project, create a new empty GitHub repository, then run these commands from the project folder (replace the URL with your own repository URL):

```bash
git init
git add .
git commit -m "Initial Nature's Flow PHP application"
git branch -M main
git remote add origin https://github.com/YOUR-USERNAME/natures-flow-water-refilling.git
git push -u origin main
```

Paste the repository URL shown by GitHub in the final section of the submitted documentation.
