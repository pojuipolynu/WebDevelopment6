<!-- 1. Продемонструвати базовий синтаксис PHP: 
робота зі змінними, з рядками
конкатенація
масиви, асоціативні масиви
explode, implode
розіменування змінних
порівняння
приведення типів
2. Продемонструвати ООП:
класи
члени класу: публічні, приватні
нащадки класу
обʼєкти
конструктор
виклик батьківського конструктора
методи
статичні методи
магічні методи
інтерфейси
трейти
паттерн Singleton

обробити GET, POST запити
показати використання масивів $_GET, $_POST, $_REQUEST
створити надбудову (клас-wrapper) над $_GET, $_POST
продемонструвати роботу з cookies 
продемонструвати роботу з сесіями  -->

<?php

session_start();

class ClassWrapper
{

    public function post(string $key)
    {
        return $_POST[$key] ?? null;
    }

    public function get(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    public function request(string $key)
    {
        return $_REQUEST[$key] ?? null;
    }

    public function postType(string $key): bool
    {
        return isset($_POST[$key]);
    }
}

$request = new ClassWrapper();

$theme = $request->get('theme', 'light');

interface PriceInterface
{
    public function getFullPrice(): float;
}

trait SuccesfullAdding
{
    public function addedToOrder()
    {
        echo "Your product is added to order";
    }
}

class Singleton
{
    protected static self|null $instance = null;

    final private function __construct()
    {
    }
    final protected function __clone()
    {
    }
    public function __wakeup()
    {
    }

    public static function getInstance(): static
    {
        if (static::$instance === null) {
            static::$instance = new static;
        }
        return static::$instance;
    }
}
 
class PizzaLogger extends Singleton
{
    private bool $delivery = false;

    public function setDelivery(bool $status): void
    {
        $this->delivery = $status;
    }

    public function log(string $msg): void
    {
        $deliveryState = $this->delivery ? "Delivery choosen" : "Delivery declined";
        echo "<h2>$deliveryState</h2> | $msg ";
    }
}

class Order
{
    public string $orderTime;

    public function __construct()
    {
        $this->orderTime = date("Y-m-d H:i:s");
    }
}

class Pizza extends Order implements PriceInterface
{
    use SuccesfullAdding;

    private string $name;
    private float $basePrice;

    private array $toppings = [];

    public function __construct(string $name, float $price, string $toppingsString = "")
    {
        parent::__construct();
        $this->name = $name;
        $this->basePrice = $price;

        $cleanedToppingsString = trim($toppingsString);
        if ($cleanedToppingsString !== "") {
            $this->toppings = explode(',', $cleanedToppingsString);
        }
    }

    public function getFullPrice(): float
    {
        $toppingsCount = count($this->toppings);
        $finalPrice = (float)$toppingsCount * 10.5; 
        return $this->basePrice + $finalPrice;
    }

    public function getToppingsString(): string
    {
        return empty($this->toppings) ? "none" : implode(', ', $this->toppings);
    }
}

class PizzaDog extends Order implements PriceInterface
{
    use SuccesfullAdding;

    private float $price;

    public function __construct(float $price)
    {
        parent::__construct();
        $this->price = $price;
    }

    public function getFullPrice(): float
    {
        return $this->price;
    }
}

$logger1 = PizzaLogger::getInstance();
$logger2 = PizzaLogger::getInstance();

if ($request->postType('set_username')) {
    $username = $request->post('username');
    setcookie('username_cookie', $username, time() + 60, "/");
    header("Location: " . $_SERVER['PHP_SELF'] . "?theme=" . $theme);
    exit;
}

if ($request->postType('add_item')) {
    $type = $request->post('item_type');
    $toppings = $request->post('toppings');

    $name = 'Pizza';
    $basePrice = ($type === 'Pizza') ? 120.0 : 70.0;


    if ($type === 'Pizza') {
        $item = new Pizza($name, $basePrice, $toppings);
        $displayToppings = $item->getToppingsString();
    } else {
        $item = new PizzaDog($basePrice);
        $displayToppings = "N/A";
    }

    $_SESSION['order'][] = [
        'name' => $name,
        'price' => $item->getFullPrice(),
        'time' => $item->orderTime,
        'toppings' => $displayToppings
    ];

    header("Location: " . $_SERVER['PHP_SELF'] . "?theme=" . $theme);
    exit;
}

if ($request->postType('clear_order')) {
    unset($_SESSION['order']);
    header("Location: " . $_SERVER['PHP_SELF'] . "?theme=" . $theme);
    exit;
}

if ($request->postType('delivery')) {
    $logger1->setDelivery($request->postType('delivery'));
}


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Pizza Order</title>
    <style>
        .dark {
            background: #333333;
            color: white;
        }

        .light {
            background: #d2d1d1;
            color: black;
        }
    </style>
</head>

<body class="<?= $theme ?>">

    <nav>
        <a href="?theme=light">Light</a> |
        <a href="?theme=dark">Dark</a>
    </nav>

    <section>
        <?php if (isset($_COOKIE['username_cookie'])): ?>
            <h3>Your name is <?= $_COOKIE['username_cookie'] ?></h3>
        <?php else: ?>
            <form method="POST">
                <input type="text" name="username" placeholder="Enter your name" required>
                <button type="submit" name="set_username">Save Name</button>
            </form>
        <?php endif; ?>
    </section>

    <div class="menu_item">
        <h2>Pizza - 120 UAH</h2>
        <form method="POST">
            <input type="hidden" name="item_type" value="Pizza">
            <input type="text" name="toppings" placeholder="Mozzarella, Meat">
            <button type="submit" name="add_item">Add to Order</button>
        </form>
    </div>


    <br>

    <div class="menu_item">
        <h2>PizzaDog - 70 UAH</h2>
        <form method="POST">
            <input type="hidden" name="item_type" value="PizzaDog">
            <button type="submit" name="add_item">Add to Order</button>
        </form>
    </div>


    <br>

    <form method="POST" action="?theme=<?= $theme ?>">
        <label>
            Request Delivery
            <input type="checkbox" name="delivery" value="1" <?= $request->post('delivery') ? 'checked' : '' ?>
                onchange="this.form.submit()">
        </label>
    </form>

    <?php $logger2->log("Delivery state changed"); ?>

    <div class="order_box">
        <h3>Order:</h3>
        <?php if (!empty($_SESSION['order'])): ?>
            <ul>
                <?php foreach ($_SESSION['order'] as $orderItem): ?>
                    <li>
                        <?= $orderItem['name'] ?>: <?= $orderItem['price'] ?> UAH
                        <br>Toppings: <?= $orderItem['toppings'] ?>
                        <br>Added: <?= $orderItem['time'] ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <form method="POST">
                <button type="submit" name="clear_order">Clear Order</button>
            </form>
        <?php else: ?>
            <p>Nothing ordered.</p>
        <?php endif; ?>
    </div>

    <hr>

    <div>
        <p>
            <h2>Current Theme:</h2><?= $request->request('theme') ?>
        </p>
    </div>

</body>

</html>