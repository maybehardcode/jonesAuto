<?php
// customer_form.php — Add a new customer with employment history
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Customer – JonesAuto</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 700px; margin: 40px auto; }
        h1 { background: #1a1a2e; color: white; padding: 15px 20px; }
        h3 { border-bottom: 2px solid #1a1a2e; padding-bottom: 5px; }
        label { display: block; margin-top: 15px; font-weight: bold; }
        input[type=text], input[type=date], select
            { width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box; }
        .row { display: flex; gap: 20px; }
        .row > div { flex: 1; }
        input[type=submit] { margin-top: 25px; padding: 10px 30px; background: #1a1a2e;
                             color: white; border: none; cursor: pointer; font-size: 16px; }
        input[type=submit]:hover { background: #333; }
        .back { margin-top: 15px; display: block; }
        .section { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-top: 20px; }
    </style>
</head>
<body>

<h1>Add New Customer</h1>

<form action="save_customer.php" method="post">

    <h3>Personal Information</h3>
    <div class="row">
        <div>
            <label>First Name</label>
            <input type="text" name="first_name" required />
        </div>
        <div>
            <label>Last Name</label>
            <input type="text" name="last_name" required />
        </div>
    </div>

    <label>Address</label>
    <input type="text" name="address" />

    <div class="row">
        <div>
            <label>City</label>
            <input type="text" name="city" value="Lethbridge" />
        </div>
        <div>
            <label>Province</label>
            <input type="text" name="province" value="AB" />
        </div>
        <div>
            <label>Postal Code</label>
            <input type="text" name="postal_code" />
        </div>
    </div>

    <div class="row">
        <div>
            <label>Phone</label>
            <input type="text" name="phone" />
        </div>
        <div>
            <label>Date of Birth</label>
            <input type="date" name="dob" />
        </div>
        <div>
            <label>Gender</label>
            <select name="gender">
                <option value="M">Male</option>
                <option value="F">Female</option>
                <option value="Other">Other</option>
            </select>
        </div>
    </div>

    <label>Tax ID (SIN)</label>
    <input type="text" name="tax_id" />

    <div class="section">
        <h3>Current Employment</h3>
        <div class="row">
            <div>
                <label>Employer</label>
                <input type="text" name="employer" />
            </div>
            <div>
                <label>Job Title</label>
                <input type="text" name="title" />
            </div>
        </div>
        <div class="row">
            <div>
                <label>Supervisor Phone</label>
                <input type="text" name="supervisor_phone" />
            </div>
            <div>
                <label>Start Date</label>
                <input type="date" name="start_date" />
            </div>
        </div>
        <label>Employer Address</label>
        <input type="text" name="emp_address" />
    </div>

    <input type="submit" value="Save Customer" />
</form>

<a class="back" href="index.php">← Back to menu</a>

</body>
</html>
