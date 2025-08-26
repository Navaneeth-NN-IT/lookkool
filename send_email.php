<?php
session_start();
include('connection.php');




// Fetch users' emails from the database
$stmt = $pdo->prepare("SELECT id, email FROM users");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Email</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            box-sizing: border-box;
        }

        .email-list {
        list-style-type: none;
        padding: 0;
        margin-top: 10px;
        max-height: 200px; /* Set the maximum height of the list */
        overflow-y: auto; /* Add vertical scrolling */
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f9f9f9;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
            margin-bottom: 20px;
        }

        .email-form {
            margin-top: 20px;
        }

        .email-form label {
            margin-bottom: 8px;
        }

        .email-form input,
        .email-form textarea,
        .email-form select {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .email-form button {
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Send Email</h1>
        <form action="process_email.php" method="POST" class="email-form">
        <input type="hidden" name="senderEmail" value="support@lookkoolladiesworld.com">
            <div class="form-group email-list ">
                <label>Recipients</label><br>
                <div class="form-check ">
                    <input type="checkbox" id="selectAll" class="form-check-input">
                    <label for="selectAll" class="form-check-label">Select All</label>
                </div>
                <?php foreach ($users as $user): ?>
                    <div class="form-check">
                        <input type="checkbox" id="<?php echo 'recipient_' . $user['id']; ?>" name="recipients[]" value="<?php echo htmlspecialchars($user['email']); ?>" class="form-check-input">
                        <label for="<?php echo 'recipient_' . $user['id']; ?>" class="form-check-label"><?php echo htmlspecialchars($user['email']); ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="form-group">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="message">Message</label>
                <textarea id="message" name="message" class="form-control" rows="10" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Send Email</button>
        </form>
    </div>

    <script>
        $(document).ready(function() {
            $('#selectAll').click(function() {
                $('input[name="recipients[]"]').prop('checked', $(this).prop('checked'));
            });
        });
    </script>
</body>

</html>
