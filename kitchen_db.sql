-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 23, 2026 at 07:53 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kitchen_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `addresses`
--

CREATE TABLE `addresses` (
  `address_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_address` text NOT NULL,
  `city` varchar(80) NOT NULL,
  `phone` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `addresses`
--

INSERT INTO `addresses` (`address_id`, `user_id`, `full_address`, `city`, `phone`) VALUES
(1, 1, 'dejffjfnjn', 'rajshahi', '01608526070'),
(2, 1, 'hhghjhh', 'Rajshahi', '7767666576766');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`cart_id`, `user_id`, `created_at`) VALUES
(1, 1, '2026-12-21 13:57:03'),
(2, 5, '2026-12-22 14:55:40'),
(3, 6, '2026-12-23 08:56:32');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_item_id` int(11) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart_items`
--

INSERT INTO `cart_items` (`cart_item_id`, `cart_id`, `product_id`, `quantity`) VALUES
(63, 3, 67, 1),
(64, 3, 66, 1);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('recipe','product') NOT NULL,
  `region_tag` varchar(60) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`, `type`, `region_tag`) VALUES
(4, 'Rice & Grains', 'product', NULL),
(10, 'Rajshahi & North Bengal Classics', 'recipe', 'Rajshahi'),
(11, 'Fish & Seafood', 'product', NULL),
(12, 'Dairy & Condiments', 'product', NULL),
(23, 'Dhaka Classics', 'recipe', 'Dhaka'),
(24, 'Barishal Kitchen', 'recipe', 'Barishal'),
(25, 'Rangpur Flavors', 'recipe', 'Rangpur'),
(26, 'Mymensingh Dishes', 'recipe', 'Mymensingh'),
(27, 'Meat & Poultry', 'product', NULL),
(29, 'Vegetables & Produce', 'product', NULL),
(31, 'Oils & Spices', 'product', NULL),
(32, 'Chattogram Specialties', 'recipe', 'Chattogram'),
(33, 'Rajshahi Delicacies', 'recipe', 'Rajshahi'),
(34, 'Khulna Cuisine', 'recipe', 'Khulna'),
(35, 'Sylhet Heritage', 'recipe', 'Sylhet'),
(36, 'Bharta & Sides', 'recipe', 'Bangladeshi'),
(37, 'Snacks & Breakfast', 'recipe', 'Everyday'),
(38, 'Desserts & Sweets', 'recipe', 'Bangladeshi'),
(39, 'Dairy & Eggs', 'recipe', 'Everyday'),
(40, 'Grains & Lentils', 'recipe', 'Bangladeshi'),
(41, 'Vegetables', 'recipe', 'Bangladeshi'),
(42, 'Spices', 'recipe', 'Bangladeshi'),
(43, 'Pantry Essentials', 'recipe', 'Everyday'),
(44, 'Beverages', 'recipe', 'Everyday');

-- --------------------------------------------------------

--
-- Table structure for table `ingredients`
--

CREATE TABLE `ingredients` (
  `ingredient_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `default_unit` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ingredients`
--

INSERT INTO `ingredients` (`ingredient_id`, `name`, `default_unit`) VALUES
(1, 'Basmati Rice', 'g'),
(2, 'Chicken', 'g'),
(3, 'Beef', 'g'),
(4, 'Onion', 'g'),
(5, 'Ginger Paste', 'tbsp'),
(6, 'Garlic Paste', 'tbsp'),
(7, 'Soybean Oil', 'ml'),
(8, 'Potato', 'g'),
(9, 'Shrimp / Chingri', 'g'),
(10, 'Shatkora', 'g'),
(11, 'Green Chili', 'pcs'),
(12, 'Turmeric Powder', 'tsp'),
(13, 'Mustard Oil', 'ml'),
(14, 'Coriander Leaf', 'g'),
(27, 'Chinigura Rice', 'g'),
(28, 'Milk', 'ml'),
(29, 'Date Palm Jaggery (Khejurer Gur)', 'g'),
(30, 'All-Purpose Flour (Maida)', 'g'),
(31, 'Chingri (Shrimp)', 'g'),
(34, 'Mutton', 'g'),
(35, 'Ilish (Hilsa)', 'g'),
(36, 'Egg', ''),
(37, 'Tomato', ''),
(38, 'Green Lentils (Masoor Dal)', ''),
(39, 'Chili Powder', ''),
(40, 'Cumin Powder', ''),
(41, 'Coriander Powder', ''),
(42, 'Salt', ''),
(43, 'Sugar', ''),
(44, 'Green Cardamom', ''),
(45, 'Cinnamon Stick', ''),
(46, 'Bay Leaf', ''),
(47, 'Eggplant (Begun)', ''),
(48, 'Dried Red Chili', ''),
(49, 'Bread', ''),
(50, 'Tea Leaves', ''),
(51, 'Moong Dal (Yellow Lentils)', ''),
(52, 'Beef Keema', ''),
(53, 'Spinach (Palong Shak)', ''),
(54, 'Cauliflower', ''),
(55, 'Ghee', ''),
(56, 'Garlic Cloves', ''),
(57, 'Garam Masala', ''),
(58, 'Fresh Mint Leaf', '');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `address_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `order_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `address_id`, `total_amount`, `status`, `order_date`) VALUES
(1, 1, 1, 700.00, 'confirmed', '2026-12-21 14:22:47'),
(8, 1, 1, 780.00, 'pending', '2026-12-23 07:27:22'),
(9, 1, 1, 360.00, 'pending', '2026-12-23 07:27:50'),
(10, 1, 2, 180.00, 'pending', '2026-12-23 07:30:27');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `quantity`, `unit_price`) VALUES
(1, 1, 1, 3, 160.00),
(2, 1, 2, 1, 220.00),
(3, 10, 67, 1, 180.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `pack_size` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_qty` int(11) NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `name`, `pack_size`, `price`, `stock_qty`, `description`, `image`) VALUES
(1, 4, 'Pran Chinigura / Basmati Rice', '1 kg Pack', 160.00, 17, 'Aromatic long-grain rice ideal for biryani and polao.', NULL),
(2, 27, 'Fresh Boiler Chicken', '1 kg Whole/Cut', 220.00, 14, 'Cleaned and ready-to-cook fresh chicken.', NULL),
(3, 27, 'Premium Fresh Beef', '1 kg Pack', 750.00, 12, 'Tender bone-in beef cuts for traditional curry.', NULL),
(4, 29, 'Local Red Onion (Deshi Piyaj)', '1 kg Pack', 90.00, 30, 'Fresh deshi onions.', NULL),
(5, 31, 'Radhuni Ginger Paste', '100 g Jar', 45.00, 25, 'Hygienic ready-to-use ginger paste.', NULL),
(6, 31, 'Radhuni Garlic Paste', '100 g Jar', 45.00, 25, 'Hygienic ready-to-use garlic paste.', NULL),
(7, 31, 'Rupchanda Soybean Oil', '1 Litre Bottle', 185.00, 20, 'Fortified soybean cooking oil.', NULL),
(8, 29, 'Fresh Potato (Alu)', '1 kg Pack', 50.00, 40, 'Medium-sized fresh potatoes.', NULL),
(9, 11, 'Fresh Bagda / Galda Chingri', '500 g Pack', 420.00, 18, 'Cleaned fresh shrimp ideal for malai curry, bhuna, and coastal dishes.', NULL),
(10, 29, 'Sylheti Shatkora', '500 g Pack', 110.00, 15, 'Aromatic citrus fruit famous in Sylheti meat and fish curries.', NULL),
(11, 29, 'Fresh Green Chili (Kacha Morich)', '250 g Pack', 40.00, 35, 'Spicy fresh green chilies for everyday cooking.', NULL),
(12, 31, 'Radhuni Turmeric Powder (Holud)', '200 g Pack', 75.00, 25, 'Pure ground turmeric for rich color and flavor.', NULL),
(13, 31, 'Pure Mustard Oil (Shorishar Tel)', '500 ml Bottle', 145.00, 22, 'Traditional pungent mustard oil for bhorta, fish, and regional dishes.', NULL),
(14, 29, 'Fresh Coriander Leaf (Dhonia Pata)', '100 g Bunch', 25.00, 40, 'Fresh fragrant coriander leaves for garnishing and curry flavor.', NULL),
(27, 27, 'Broiler Chicken', '500g', 160.00, 30, NULL, NULL),
(28, 29, 'Fresh Potato', '1kg', 55.00, 50, NULL, NULL),
(29, 4, 'Aromatic Chinigura Rice', '1kg', 145.00, 40, NULL, NULL),
(30, 31, 'Pure Mustard Oil', '500ml', 135.00, 35, NULL, NULL),
(31, 12, 'Fresh Liquid Milk', '1L', 95.00, 40, NULL, NULL),
(32, 12, 'Rajshahi Khejurer Gur', '500g', 220.00, 25, NULL, NULL),
(33, 4, 'White Maida Flour', '1kg', 70.00, 45, NULL, NULL),
(34, 11, 'Fresh Chingri Shrimp', '500g', 420.00, 20, NULL, NULL),
(35, 29, 'Deshi Red Onion', '1kg', 80.00, 50, NULL, NULL),
(42, 27, 'Fresh Beef', '1kg', 780.00, 25, NULL, NULL),
(43, 27, 'Deshi Mutton', '1kg', 1150.00, 15, NULL, NULL),
(44, 11, 'Padma Ilish', '800g', 1450.00, 18, NULL, NULL),
(45, 4, 'Premium Basmati Rice', '1kg', 260.00, 40, NULL, NULL),
(47, 39, 'Farm Eggs (12 pcs)', '', 150.00, 50, 'Fresh farm eggs for daily cooking and breakfast.', NULL),
(48, 40, 'Red Masoor Dal', '', 135.00, 50, 'Split red lentils ideal for everyday dal and khichuri.', NULL),
(49, 41, 'Fresh Tomatoes', '', 70.00, 50, 'Ripe red tomatoes for curry, bhuna, and salad.', NULL),
(50, 41, 'Brinjal / Eggplant', '', 65.00, 50, 'Fresh eggplants great for begun bharta and curry.', NULL),
(51, 42, 'Chili Powder', '', 110.00, 50, 'Vibrant ground red chili powder for rich color and heat.', NULL),
(52, 42, 'Cumin & Coriander Spice Pack', '', 125.00, 50, 'Aromatic roasted spice blend for curries and bhuna.', NULL),
(53, 43, 'Pure Cane Sugar', '', 130.00, 50, 'Fine refined sugar for tea, desserts, and baking.', NULL),
(54, 44, 'Premium Black Tea Leaves', '', 160.00, 50, 'Strong brisk tea leaves for morning and evening chai.', NULL),
(62, 40, 'Moong Dal (Yellow Lentils)', '', 145.00, 50, 'Fragrant split yellow moong dal for bhuna khichuri and dal.', NULL),
(63, 43, 'Beef Keema', '', 780.00, 50, 'Freshly minced beef ideal for keema bhuna and cutlets.', NULL),
(64, 41, 'Spinach (Palong Shak)', '', 40.00, 50, 'Fresh green palong shak for chingri-shak and stir-fries.', NULL),
(65, 41, 'Cauliflower', '', 55.00, 50, 'Crisp farm cauliflower for winter curries and bhaji.', NULL),
(66, 39, 'Pure Desi Ghee', '', 260.00, 50, 'Rich aromatic ghee for khichuri, polao, and sweets.', NULL),
(67, 41, 'Garlic Cloves', '', 180.00, 50, 'Whole garlic bulbs and cloves for tarka, bhuna, and stir-fry.', NULL),
(68, 42, 'Garam Masala Powder', '', 120.00, 50, 'Balanced whole-spice blend for rich meat and curry dishes.', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `recipes`
--

CREATE TABLE `recipes` (
  `recipe_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `instructions` text NOT NULL,
  `base_servings` int(11) NOT NULL DEFAULT 4,
  `prep_time` varchar(50) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `recipes`
--

INSERT INTO `recipes` (`recipe_id`, `category_id`, `title`, `instructions`, `base_servings`, `prep_time`, `image`, `created_at`) VALUES
(1, 23, 'Old Dhaka Style Chicken Biryani', '1. Marinate chicken with ginger paste, garlic paste, and salt for 30 mins.\n2. Fry sliced onions in oil until golden brown.\n3. Cook marinated chicken with fried onions and potatoes until tender.\n4. Layer soaked Basmati rice over chicken and dum cook for 25 minutes on low heat.\n5. Serve hot with salad.', 4, '60 mins', NULL, '2026-12-21 12:19:21'),
(2, 32, 'Chattogram Mezbani Style Beef', '1. Clean beef thoroughly and mix with onion, ginger paste, garlic paste, and oil.\n2. Let it marinate for 45 minutes.\n3. Cook on medium heat covered until beef releases water.\n4. Simmer on low heat for 1 hour until meat is tender and gravy is thick.\n5. Serve warm with plain rice.', 4, '90 mins', NULL, '2026-12-21 12:19:21'),
(3, 35, 'Sylheti Shatkora Beef Curry', '1. Cut shatkora into thick wedges with skin intact and wash well.\n2. Sauté onions, ginger-garlic paste, and spices in mustard oil until fragrant.\n3. Add beef cubes and cook until sealed, then simmer with water until nearly tender.\n4. Stir in the shatkora wedges and cook for the final 12–15 minutes so citrus aroma infuses the gravy without turning mushy.', 4, '75 mins', NULL, '2026-12-22 05:33:35'),
(4, 34, 'Khulna Style Chingri Bhuna', '1. Clean shrimp and lightly toss with a pinch of turmeric and salt.\n2. Lightly pan-sear shrimp and keep aside.\n3. Sauté chopped onions, ginger paste, garlic paste, and green chilies in oil.\n4. Add shrimp back with a splash of water, simmer until oil separates, and garnish with coriander leaf.', 4, '35 mins', NULL, '2026-12-22 05:33:35'),
(5, 10, 'North Bengal Mustard Chicken Bhuna', '1. Cut chicken into curry pieces and wash well.\n2. Heat mustard oil and soybean oil together, then sauté onions and green chilies.\n3. Add ginger paste, garlic paste, turmeric, and chicken; stir well.\n4. Simmer on low heat until chicken is tender and top with fresh coriander leaf.', 4, '50 mins', NULL, '2026-12-22 05:33:35'),
(6, 23, 'Homestyle Potato & Chicken Tehari', '1. Cut chicken and potatoes into medium pieces.\n2. Sauté onions, ginger paste, and garlic paste in oil, then cook chicken and potatoes.\n3. Add soaked rice and hot water, cover, and cook on low heat until rice is fluffy.\n4. Garnish with green chilies and serve warm.', 4, '55 mins', NULL, '2026-12-22 05:33:35'),
(7, 23, 'Old Dhaka Shahi Morog Polao', '1. Cut chicken into four large pieces and lightly fry in oil.\n2. Sauté onions, ginger paste, and garlic paste.\n3. Add chicken and simmer until tender.\n4. Add soaked rice, hot water, and cook covered until grains are separate and aromatic.', 4, '50 mins', NULL, '2026-12-22 05:45:53'),
(8, 33, 'Rajshahi Patishapta & Sweet Rice', '1. Prepare a light batter and cook thin crepes on a lightly greased pan.\n2. Simmer rice with milk and sweetening until thick and creamy.\n3. Spoon filling onto each crepe, roll neatly, and serve warm.', 4, '40 mins', NULL, '2026-12-22 05:45:53'),
(9, 34, 'Khulna Shatkora & Chingri Curry', '1. Clean shrimp and toss with turmeric and salt.\n2. Sauté onions, ginger paste, and garlic paste in oil.\n3. Add shrimp and wedges of Shatkora, simmer gently until flavors blend, and serve hot.', 4, '40 mins', NULL, '2026-12-22 05:45:53'),
(10, 23, 'Old Dhaka Kacchi Biryani', '1. Clean and marinate the mutton with yogurt/spices, ginger-garlic paste, salt, and mustard oil for at least 1 hour.\n2. Wash and soak basmati rice for 30 minutes, then parboil until 70% cooked.\n3. Layer marinated mutton and sliced potatoes at the bottom of a heavy handi, top with parboiled rice and oil/ghee.\n4. Seal the lid tightly with dough or foil and slow-cook on low dum heat for 45–55 minutes.\n5. Rest for 10 minutes before gently fluffing and serving hot.', 4, '90 mins', NULL, '2026-12-22 10:38:49'),
(11, 32, 'Mezbani Beef Curry', '1. Wash beef cubes thoroughly and combine with sliced onions, ginger-garlic paste, spices, and mustard oil.\n2. Sear on medium-high heat for 10 minutes until browned and aromatic.\n3. Add warm water, cover, and slow-simmer for 45–60 minutes until the beef turns tender.\n4. Bhuna on low heat until the gravy thickens and oil separates.\n5. Serve hot with white rice or traditional mezbani polao.', 4, '75 mins', NULL, '2026-12-22 10:38:49'),
(12, 33, 'Rajshahi Kala Bhuna', '1. Mix beef cubes with sliced onions, ginger-garlic paste, roasted spice blend, salt, and mustard oil.\n2. Cook covered on medium-low heat so the meat releases natural juices and cooks tender.\n3. Uncover and slowly roast/bhuna on low heat, stirring periodically until the color turns deep rich brown.\n4. Finish with tempered sliced onions/spices in oil for 2–3 minutes and serve.', 4, '80 mins', NULL, '2026-12-22 10:38:49'),
(13, 34, 'Khulna Chingri Malai Curry', '1. Clean shrimp (chingri) and lightly toss with a pinch of turmeric and salt.\n2. Sauté finely chopped onions and ginger-garlic paste in oil until soft and fragrant.\n3. Add milk and simmer gently to create a smooth, rich gravy.\n4. Add shrimp and green chilies, cook for 5–7 minutes until tender without overcooking, and serve with steamed rice.', 4, '40 mins', NULL, '2026-12-22 10:38:49'),
(14, 24, 'Barishal Ilish Bhapa', '1. Clean ilish (hilsa) steaks and place them in a steel/heatproof container.\n2. Whisk mustard oil, sliced/ground onion, green chilies, turmeric, and salt with a splash of water.\n3. Pour the marinade evenly over the fish pieces and cover the container.\n4. Steam over a pot of boiling water for 18–22 minutes until cooked through, then rest 5 minutes before serving.', 3, '30 mins', NULL, '2026-12-22 10:38:49'),
(15, 4, 'Bhuna Khichuri', 'Comforting Bangladeshi rice and roasted moong dal khichuri cooked with warm spices and ghee.', 4, '40 mins', NULL, '2026-12-23 04:06:01'),
(16, 4, 'Palong Shak with Chingri', 'Fresh spinach sauteed with savory chingri, garlic, and gentle spices.', 3, '25 mins', NULL, '2026-12-23 04:06:01'),
(17, 4, 'Beef Keema Bhuna', 'Rich minced beef bhuna slow-cooked with onion, tomato, ginger-garlic, and garam masala.', 4, '50 mins', NULL, '2026-12-23 04:06:01'),
(18, 4, 'Cauliflower & Potato Curry', 'Classic winter vegetable curry with cauliflower, potato, tomato, and cumin-coriander.', 4, '35 mins', NULL, '2026-12-23 04:06:01'),
(19, 4, 'Garlic & Chili Egg Curry', 'Boiled eggs simmered in a spiced onion-tomato gravy finished with roasted garlic.', 3, '30 mins', NULL, '2026-12-23 04:06:01'),
(20, 4, 'Ghee Rice (Polao)', 'Fragrant short-grain rice cooked in ghee with whole spices and mild sweetness.', 4, '35 mins', NULL, '2026-12-23 04:06:01');

-- --------------------------------------------------------

--
-- Table structure for table `recipe_ingredients`
--

CREATE TABLE `recipe_ingredients` (
  `id` int(11) NOT NULL,
  `recipe_id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty_per_serving` decimal(8,2) NOT NULL,
  `unit` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `recipe_ingredients`
--

INSERT INTO `recipe_ingredients` (`id`, `recipe_id`, `ingredient_id`, `product_id`, `qty_per_serving`, `unit`) VALUES
(1, 1, 1, 1, 125.00, 'g'),
(2, 1, 2, 2, 200.00, 'g'),
(3, 1, 4, 4, 50.00, 'g'),
(4, 1, 5, 5, 0.50, 'tbsp'),
(5, 1, 6, 6, 0.50, 'tbsp'),
(6, 1, 7, 7, 25.00, 'ml'),
(7, 1, 8, 8, 75.00, 'g'),
(8, 2, 3, 3, 250.00, 'g'),
(9, 2, 4, 4, 75.00, 'g'),
(10, 2, 5, 5, 0.75, 'tbsp'),
(11, 2, 6, 6, 0.75, 'tbsp'),
(12, 2, 7, 7, 30.00, 'ml'),
(13, 3, 3, 3, 220.00, 'g'),
(14, 3, 10, 10, 100.00, 'g'),
(15, 3, 12, 12, 0.50, 'tsp'),
(16, 3, 5, 5, 0.50, 'tbsp'),
(20, 4, 9, 9, 125.00, 'g'),
(21, 4, 4, 4, 50.00, 'g'),
(22, 4, 11, 11, 2.00, 'pcs'),
(23, 4, 14, 14, 20.00, 'g'),
(27, 5, 2, 2, 200.00, 'g'),
(28, 5, 13, 13, 15.00, 'ml'),
(29, 5, 4, 4, 60.00, 'g'),
(30, 5, 11, 11, 2.00, 'pcs'),
(34, 7, 1, 1, 125.00, 'g'),
(35, 7, 2, 2, 200.00, 'g'),
(36, 7, 4, 4, 50.00, 'g'),
(37, 6, 2, 27, 150.00, 'g'),
(38, 6, 8, 28, 100.00, 'g'),
(39, 6, 27, 29, 120.00, 'g'),
(40, 6, 13, 30, 25.00, 'ml'),
(44, 8, 30, 33, 100.00, 'g'),
(45, 8, 28, 31, 200.00, 'ml'),
(46, 8, 29, 32, 75.00, 'g'),
(47, 8, 27, 29, 100.00, 'g'),
(51, 9, 31, 34, 150.00, 'g'),
(52, 9, 10, 10, 80.00, 'g'),
(53, 9, 4, 35, 60.00, 'g'),
(54, 9, 13, 30, 25.00, 'ml'),
(58, 10, 34, 43, 180.00, 'g'),
(59, 10, 1, 45, 150.00, 'g'),
(60, 10, 8, 28, 80.00, 'g'),
(61, 11, 3, 42, 180.00, 'g'),
(62, 11, 4, 35, 60.00, 'g'),
(63, 11, 13, 30, 25.00, 'ml'),
(64, 12, 3, 42, 175.00, 'g'),
(65, 12, 4, 35, 70.00, 'g'),
(66, 12, 13, 30, 30.00, 'ml'),
(67, 13, 31, 34, 150.00, 'g'),
(68, 13, 28, 31, 120.00, 'ml'),
(69, 13, 4, 35, 50.00, 'g'),
(70, 3, 4, 35, 60.00, 'g'),
(71, 14, 35, 44, 160.00, 'g'),
(72, 14, 13, 30, 35.00, 'ml'),
(73, 14, 4, 35, 40.00, 'g'),
(74, 11, 5, 5, 1.00, 'tbsp'),
(75, 12, 5, 5, 1.00, 'tbsp'),
(76, 11, 6, 6, 1.00, 'tbsp'),
(77, 12, 6, 6, 1.00, 'tbsp'),
(78, 13, 6, 6, 1.00, 'tbsp'),
(79, 13, 11, 11, 2.00, 'pcs'),
(80, 14, 11, 11, 2.00, 'pcs'),
(81, 15, 27, 1, 100.00, 'g'),
(82, 15, 6, 6, 5.00, 'g'),
(83, 15, 55, 1, 10.00, 'ml'),
(84, 15, 5, 5, 5.00, 'g'),
(85, 15, 11, 11, 1.00, 'pcs'),
(86, 15, 51, 1, 60.00, 'g'),
(87, 15, 4, 4, 30.00, 'g'),
(88, 15, 42, 1, 2.00, 'g'),
(89, 15, 12, 12, 2.00, 'g'),
(96, 16, 31, 9, 75.00, 'g'),
(97, 16, 56, 6, 2.00, 'pcs'),
(98, 16, 11, 11, 1.00, 'pcs'),
(99, 16, 4, 4, 20.00, 'g'),
(100, 16, 42, 1, 2.00, 'g'),
(101, 16, 7, 7, 10.00, 'ml'),
(102, 16, 53, 1, 120.00, 'g'),
(103, 17, 52, 3, 125.00, 'g'),
(104, 17, 39, 11, 3.00, 'g'),
(105, 17, 40, 52, 3.00, 'g'),
(106, 17, 57, 1, 2.00, 'g'),
(107, 17, 6, 6, 5.00, 'g'),
(108, 17, 5, 5, 5.00, 'g'),
(109, 17, 4, 4, 40.00, 'g'),
(110, 17, 42, 1, 2.00, 'g'),
(111, 17, 7, 7, 12.00, 'ml'),
(112, 17, 37, 49, 35.00, 'g'),
(118, 18, 54, 1, 100.00, 'g'),
(119, 18, 14, 14, 10.00, 'g'),
(120, 18, 41, 14, 3.00, 'g'),
(121, 18, 40, 52, 3.00, 'g'),
(122, 18, 4, 4, 25.00, 'g'),
(123, 18, 8, 8, 60.00, 'g'),
(124, 18, 42, 1, 2.00, 'g'),
(125, 18, 7, 7, 10.00, 'ml'),
(126, 18, 37, 49, 30.00, 'g'),
(127, 18, 12, 12, 2.00, 'g'),
(133, 19, 39, 11, 3.00, 'g'),
(134, 19, 36, 47, 1.50, 'pcs'),
(135, 19, 56, 6, 2.00, 'pcs'),
(136, 19, 4, 4, 30.00, 'g'),
(137, 19, 8, 8, 40.00, 'g'),
(138, 19, 42, 1, 2.00, 'g'),
(139, 19, 7, 7, 10.00, 'ml'),
(140, 19, 37, 49, 30.00, 'g'),
(141, 19, 12, 12, 2.00, 'g'),
(148, 20, 46, 1, 1.00, 'pcs'),
(149, 20, 27, 1, 110.00, 'g'),
(150, 20, 45, 1, 1.00, 'pcs'),
(151, 20, 55, 1, 12.00, 'ml'),
(152, 20, 44, 11, 1.00, 'pcs'),
(153, 20, 4, 4, 25.00, 'g'),
(154, 20, 42, 1, 2.00, 'g'),
(155, 20, 43, 53, 3.00, 'g');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `review_id` int(11) NOT NULL,
  `recipe_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `phone`, `role`, `created_at`) VALUES
(1, 'Md Ansarullah Tohor', 'mdansarullahtohor@gmail.com', '$2y$10$vkAno8CRzUR5Viy/9FQ7tO67pK2uCEWvA6e3ZH91b3hsOWj5do2sK', '01608526070', 'admin', '2026-12-21 13:53:48'),
(5, 'adnan', 'jhdejhdeebh@gmail.com', '$2y$10$A/5pl2eiehesem74OQjIOe.21t1ow6LaXGprmh3gYJl732VcnNWsW', '01775647465', 'customer', '2026-12-22 14:37:44'),
(6, 'adnan', 'huj@gmail.com', '$2y$10$THITVRg1BFNzI1zV29ymDOseyteIxGAP0HmZ.iEOYCB3y6HsHLpgC', '01343432828', 'customer', '2026-12-23 07:44:33');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `wishlist_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `recipe_id` int(11) NOT NULL,
  `saved_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`address_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD UNIQUE KEY `unique_cart_product` (`cart_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `ingredients`
--
ALTER TABLE `ingredients`
  ADD PRIMARY KEY (`ingredient_id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `address_id` (`address_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `recipes`
--
ALTER TABLE `recipes`
  ADD PRIMARY KEY (`recipe_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `recipe_ingredients`
--
ALTER TABLE `recipe_ingredients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `recipe_id` (`recipe_id`),
  ADD KEY `ingredient_id` (`ingredient_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `recipe_id` (`recipe_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`wishlist_id`),
  ADD UNIQUE KEY `unique_user_recipe` (`user_id`,`recipe_id`),
  ADD KEY `recipe_id` (`recipe_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `addresses`
--
ALTER TABLE `addresses`
  MODIFY `address_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `cart_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `ingredients`
--
ALTER TABLE `ingredients`
  MODIFY `ingredient_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `recipes`
--
ALTER TABLE `recipes`
  MODIFY `recipe_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `recipe_ingredients`
--
ALTER TABLE `recipe_ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=156;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `wishlist_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`cart_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`address_id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `recipes`
--
ALTER TABLE `recipes`
  ADD CONSTRAINT `recipes_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `recipe_ingredients`
--
ALTER TABLE `recipe_ingredients`
  ADD CONSTRAINT `recipe_ingredients_ibfk_1` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`recipe_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recipe_ingredients_ibfk_2` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`ingredient_id`),
  ADD CONSTRAINT `recipe_ingredients_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`recipe_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`recipe_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
