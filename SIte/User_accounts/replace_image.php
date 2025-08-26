<?php
session_start();
include('connection.php');

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $oldImageId = $_POST['oldImageId'];
    $productId = $_POST['productId'];
    $newImage = $_FILES['newImage'];

    if ($oldImageId && $productId && $newImage) {
        $stmt = $pdo->prepare("SELECT IMAGE FROM products WHERE ID = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            $images = explode(",", $product['IMAGE']);
            $index = array_search($oldImageId, $images);

            if ($index !== false) {
                // Handle file upload
                $targetDir = "images/";
                $targetFile = $targetDir . basename($newImage['name']);
                move_uploaded_file($newImage['tmp_name'], $targetFile);

                // Replace the old image with the new one in the array
                $images[$index] = $targetFile;
                $updatedImages = implode(",", $images);
                $stmt = $pdo->prepare("UPDATE products SET IMAGE = ? WHERE ID = ?");
                $stmt->execute([$updatedImages, $productId]);

                if (file_exists($oldImageId)) {
                    unlink($oldImageId); // Delete the old image file from the server
                }

                echo "Image replaced successfully";
                exit;
            }
        }
    }

    echo "Error replacing image";
    exit;
}
?>