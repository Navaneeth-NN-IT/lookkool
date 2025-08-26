

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
<style>
    *{
    box-sizing: border-box;
}

body {
   
    font-family: "Inter", sans-serif;
    margin: 0;
    padding: 0;
}

main {
   
    margin: 2rem auto;
    max-width: 90%;
    padding-bottom: 20px;
}

.cover {
    align-items: center;
    display: flex;
    justify-content: space-between;
    padding: 0 20px;
}
.productssection{
    background-color: #f5f5f5;
}
.category-section {
    padding: 0 0 0 20px;
    position: relative;

}
.category-section:first-of-type {
    margin-bottom: 2rem;
}
.category-section ul {
    display: flex;
    list-style: none;
    margin: 0;
    overflow: auto;
    padding: 0 0 10px 0;
    width: 99%;
}
.category-section ul li {
    display: flex;
    flex-direction: column;
    align-items: flex-start; /* Align items to the start of the cross axis (vertically) */
    background: #fff;
    height: 485px;
    margin-right: 95px;
    min-width: 304px;
    box-shadow: 0px 4px 12px rgba(0, 0, 0, 0.2);
    justify-content: center; /* Center items vertically */
}
 
.category-section ul li img {
    max-width: 260px;
    height: 260px;
    margin: 0 auto; /* Center the image horizontally */
    align-self: center; /* Center the image vertically */
}




.product-brand {
  font-size: 12px;
  line-height: 1;
  margin-top: 12px;
  margin-bottom: 0;
  color: #646464;
}

.product-cat {
  font-size: 12px;
  line-height: 1;
  margin-top: 12px;
  margin-bottom: 0;
  color: #646464;
  background: #f5f5f5;
  padding: 6px 12px;
  border-radius: 0;
}

.product-name {
  font-size: 1.7rem;
  line-height: 1;
  margin-bottom: 6px;
  margin-top: 10px;
  color: #000;
  font-weight: 700;
  margin-left:25px;
}

.flex-row {
  display: flex;
  justify-content: start;
  align-items: left !important;
}

.space-between {
  justify-content: space-between;
}

.w-full {
  width: 100%;
}

.mb-sm {
  margin-bottom: 8px;
}

.price {
  margin-left: 25px;
  text-align: right !important;
}

.strike {
  text-decoration: line-through;
  opacity: 0.4;
}

.btn-col {
    width: 85%; /* Keep the button width at 85% */
    display: flex;
    margin: 0 auto; /* Center the button horizontally */
    text-align: center; /* Ensure button text is centered */
}

.icon-link {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  color: #fff;
  background: #000;
  padding: 1.4em 0;
  border-radius: 0;
  transition: background 0.3s ease;
  text-decoration: none;
  line-height: 1;
  font-size: 14px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 3px;
  
}

.rubicons {
  width: 24px;
  margin-left: 8px;
  transition: transform 0.3s ease;
}

.icon-link:hover {
  background: #333;
  text-decoration: none;
  color: #fff;
}

.icon-link:hover > .rubicons {
  transform: translate(3px, -3px);
}

.hide {
  display: none;
}

.category-section ul li .product-name
{
  text-align: left; /* Align text to the left */
  align-self: flex-start; /* Align text to the start of the cross axis (vertically) */
}




</style>
</head>
<body>
<div class="productssection">
    <main>
        <?php
        include('connection.php');

        $category_query = "SELECT * FROM categories";
        $category_result = $pdo->query($category_query);

        // 3. Loop Through Categories
        if ($category_result->rowCount() > 0) {
            while ($category_row = $category_result->fetch(PDO::FETCH_ASSOC)) {
                $category_id = $category_row['category_id'];
                $category_name = $category_row['category_name'];

                // 4. Query Products for Each Category
                $product_query = "SELECT * FROM products WHERE category_id = $category_id";
                $product_result = $pdo->query($product_query);

                // 5. Populate HTML
                echo "<div class='cover'>";
                echo "<h2>$category_name</h2>";
                echo "<a href=''>See All Items</a>";
                echo "</div>";
                echo "<div class='category-section'>";
                echo "<ul>";

                if ($product_result->rowCount() > 0) {
                    while ($product_row = $product_result->fetch(PDO::FETCH_ASSOC)) {
                        echo "<li>";
                        echo "<img src='{$product_row['IMAGE']}' >";
                        



                        // Assuming 'category' and 'price' are columns in your 'products' table
                        echo "<h1 class='product-name'>{$product_row['PRODUCT_NAME']}</h1>";

                        // Assuming 'old_price' and 'new_price' are columns in your 'products' table
                        echo "<div class='flex-row'>";

                        echo "<p class='price'>$<span>{$product_row['PRICE']}</span></p>";
                        echo "</div>";

                        echo "<div class='btn-col'>";
                        echo "<a href='productdet.php?product_id={$product_row['ID']}' class='icon-link'>Purchase";
                        echo "<svg fill='none' class='rubicons arrow-right-up' xmlns='http://www.w3.org/2000/svg' width='auto' height='auto' viewBox='0 0 24 24' stroke='currentColor' stroke-width='2'>";
                        echo "<path d='M17.9645 12.9645l.071-7h-7.071' stroke-linecap='round'></path>";
                        echo "<path d='M5.9645 17.9645l12-12' stroke-linecap='round' stroke-linejoin='round'></path>";
                        echo "</svg>";
                        echo "</a>";
                        echo "</div>";

                        echo "</li>";
                    }
                }

                echo "</ul>";
                echo "</div>";
            }
        }

        ?>
    </main>
</div>



<script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
</body>
</html>
