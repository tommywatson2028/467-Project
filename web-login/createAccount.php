<?php
	// show error if login failed
	if(isset($_GET['failed'])){
		echo "<a class='error' href='createAccount.php'>Login attempt failed, please try again</a>";
	}
?>

<html>
    <head>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Create Account</title>
        <link rel="stylesheet" type="text/css" href="../shared/css/styles.css">
        <link rel="stylesheet" type="text/css" href="../shared/css/loginStyles.css">
    </head>
    <body class="login-page">
        <div class="login-card">
            <img class="logo" src="../shared/images/NEMT_LOGO.png" alt="NEMT Auto Parts Logo">
            <h2>Create Account</h2>
            <form method="POST" action="../backend/login-svc/createEmployeeAccount.php" class="login-form"> 
                <div class="form-group">
					<label>First name*</label><br>
					<input type="text" name="FirstName" class="input-field" required><br>
				</div>
                <div class="form-group">
					<label>Last name*</label><br>
					<input type="text" name="LastName" class="input-field" required><br>
				</div>
				<div class="form-group">
					<label>Email*</label><br>
					<input type="text" name="Email" class="input-field" required><br>
				</div>
				<div class="form-group">
					<label>Username*</label><br>
					<input type="text" name="Username" class="input-field" required><br>
				</div>
                <div class="form-group">
					<label>Password*</label><br>
					<input type="password" name="Password" class="input-field" required><br>
				</div>
				<input type="submit" value="Create" class="login-btn"><br>
			</form>
            <div class="form-footer">
				<a href="loginPage.php">↩ Back</a>
			</div>
        </div>
    </body>
</html> 