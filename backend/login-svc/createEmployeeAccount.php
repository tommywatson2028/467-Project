<?php
    if($_SERVER["REQUEST_METHOD"] == "POST") {
        //connect to database
        include '../../shared/setConnectionParams.php';
        try { // if something goes wrong, an exception is thrown
            $pdo = new PDO($dsn, $username, $password);
        }
        catch(PDOException $e) { // handle that exception
            echo "Connection to database failed: " . $e->getMessage();
        }
    } else {
        // if not accessed via POST, redirect to login page
        header('Location: ../../web-login/createAccount.php');
        exit;
    }
			
    $firstName = trim($_POST['FirstName'] ?? '');
	$lastName = trim($_POST['LastName'] ?? '');
	$email = trim($_POST['Email'] ?? '');
    $usernameInput = trim($_POST['Username'] ?? '');
	$passwordInput =($_POST['Password'] ?? '');

	// Validate required fields
    if ( $firstName === '' || $lastName === '' || $email === '' || $usernameInput === '' || $passwordInput === '') {
        $message = "All fields are required.";
        header('Location: ../../web-login/createAccount.php?failed=1');
        exit;		
    } else {
		//check if username already exists
		$sql = "SELECT EmpID FROM EMPLOYEE WHERE Username = :Username OR Email = :Email";
		$result = $pdo->prepare($sql);
        $result->execute([':Username' => $usernameInput,':Email' => $email]);
		
		if ($result->fetch()) {
			$message = "Username or email already exists.";
            header('Location: ../../web-login/createAccount.php?failed=1');
            exit;		
		} else {
			// Hash the employee's password
			$hashedPassword = password_hash($passwordInput, PASSWORD_DEFAULT);
			// Insert the new employee into the database
			$sql = "INSERT INTO EMPLOYEE (FirstName, LastName, Email, Username, Password) 
					VALUES (:FirstName, :LastName, :Email, :Username, :Password)";

			$prepared = $pdo->prepare($sql);
			$prepared->execute([
				':FirstName' => $firstName,
				':LastName' => $lastName,
				':Email' => $email,
				':Username' => $usernameInput,
				':Password' => $hashedPassword
			]);

			$message = "Employee account created successfully!";
            header('Location: ../../web-login/loginPage.php');
            exit;
		}		
	}
?>