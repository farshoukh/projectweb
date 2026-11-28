CREATE DATABASE qr2menu;
USE qr2menu;

CREATE TABLE users (
    UserID INT AUTO_INCREMENT PRIMARY KEY,
    FullName VARCHAR(100) NOT NULL,
    Email VARCHAR(150) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL
);

CREATE TABLE shops (
    StoreID INT AUTO_INCREMENT PRIMARY KEY,
    OwnerID INT NOT NULL,
    StoreName VARCHAR(150) NOT NULL,
    PageID VARCHAR(32) NOT NULL UNIQUE,

    FOREIGN KEY (OwnerID)
    REFERENCES users(UserID)
    ON DELETE CASCADE
);

CREATE TABLE categories (
    CategoryID INT AUTO_INCREMENT PRIMARY KEY,
    StoreID INT NOT NULL,
    CategoryName VARCHAR(100) NOT NULL,
    FOREIGN KEY (StoreID) REFERENCES shops(StoreID)
    ON DELETE CASCADE
);

CREATE TABLE menu_items (
    ItemID INT AUTO_INCREMENT PRIMARY KEY,
    CategoryID INT NOT NULL,
    ItemName VARCHAR(150) NOT NULL,
    Description TEXT,
    Price DECIMAL(10,2) NOT NULL,
    ImageURL VARCHAR(500),
    FOREIGN KEY (CategoryID) REFERENCES categories(CategoryID)
    ON DELETE CASCADE,
    CHECK (Price >= 0)
);


-- insert owner data missing

INSERT INTO shops (OwnerID, StoreName, PageID) VALUES (1, 'Olive & Thyme', 'olive-thyme');
INSERT INTO shops (OwnerID, StoreName, PageID) VALUES (1, 'The Daily Grind', 'daily-grind');
INSERT INTO shops (OwnerID, StoreName, PageID) VALUES (1, 'Bun & Co.', 'bun-co');
INSERT INTO shops (OwnerID, StoreName, PageID) VALUES (1, 'Downtown Branch', 'downtown-branch');
INSERT INTO shops (OwnerID, StoreName, PageID) VALUES (1, 'Westside Market', 'westside-market');
INSERT INTO shops (OwnerID, StoreName, PageID) VALUES (1, 'Northgate Plaza', 'northgate-plaza');


INSERT INTO categories (StoreID, CategoryName) VALUES (4, 'Burgers');
INSERT INTO categories (StoreID, CategoryName) VALUES (4, 'Drinks');
INSERT INTO categories (StoreID, CategoryName) VALUES (4, 'Desserts');

INSERT INTO menu_items (CategoryID, ItemName, Description, Price, ImageURL)
VALUES (1, 'Cheese Burger', 'Beef patty, cheddar, lettuce and tomato', 8.00, 'assets/burger.jpg');
INSERT INTO menu_items (CategoryID, ItemName, Description, Price, ImageURL)
VALUES (1, 'Chicken Burger', 'Crispy chicken, mayo and pickles', 7.00, 'assets/burger2.jpg');
INSERT INTO menu_items (CategoryID, ItemName, Description, Price, ImageURL)
VALUES (2, 'Lemonade', 'Fresh lemon juice with mint', 3.00, 'assets/lemonade.jpg');
INSERT INTO menu_items (CategoryID, ItemName, Description, Price, ImageURL)
VALUES (3, 'Cheesecake', 'Creamy cheesecake with strawberry sauce', 5.00, 'assets/cheesecake.jpg');


