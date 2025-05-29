CREATE TABLE users(
    user_id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password_ TEXT NOT NULL,
    full_name TEXT NOT NULL,
    profile_photo TEXT
);

CREATE TABLE user_roles(
    user_id INTEGER,
    role TEXT CHECK (role IN ('client', 'freelancer', 'admin')),
    PRIMARY KEY (user_id, role),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE categories(
    category_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL
);

CREATE TABLE services(
    service_id INTEGER PRIMARY KEY AUTOINCREMENT,
    freelancer_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    description TEXT,
    about_freelancer TEXT,
    why_work_with_me TEXT,
    services TEXT,
    features TEXT,
    category_id INTEGER,
    price REAL NOT NULL,
    delivery_time_days INTEGER NOT NULL,
    service_image TEXT,
    FOREIGN KEY (freelancer_id) REFERENCES users(user_id),
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

CREATE TABLE messages (
    message_id INTEGER PRIMARY KEY AUTOINCREMENT,
    sender_id INTEGER NOT NULL,
    receiver_id INTEGER NOT NULL,
    content TEXT NOT NULL,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(user_id),
    FOREIGN KEY (receiver_id) REFERENCES users(user_id)
    ALTER TABLE messages ADD COLUMN is_notification BOOLEAN DEFAULT FALSE; -- Optional: to track if the message is a notification
);

CREATE TABLE orders (
        order_id INTEGER PRIMARY KEY AUTOINCREMENT,
        client_id INTEGER NOT NULL,
        freelancer_id INTEGER NOT NULL,
        service_id INTEGER NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending' CHECK (
        status IN ('pending', 'completed')
    ),        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES users(user_id),
        FOREIGN KEY (freelancer_id) REFERENCES users(user_id),
        FOREIGN KEY (service_id) REFERENCES services(service_id)
);

CREATE TABLE ratings (
    rating_id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL UNIQUE, -- one rating per order
    client_id INTEGER NOT NULL,
    freelancer_id INTEGER NOT NULL,
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    review TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (client_id) REFERENCES users(user_id),
    FOREIGN KEY (freelancer_id) REFERENCES users(user_id)
);

CREATE TABLE freelancer_profile (
    user_id INTEGER PRIMARY KEY,
    bio TEXT,
    skills TEXT,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);