-- Royyal Birdis Hotel - rooms and website texts
-- No user accounts are stored here. The administrator is created with
-- backend/scripts/create_admin.php, customers register themselves.

SET NAMES utf8mb4;

-- One account for each role. The passwords are in README.md
INSERT INTO users (first_name, last_name, sex, username, password_hash, phone, email, role) VALUES
('Hotel', 'Administrator', 'Male', 'hoteladmin', '$2y$10$BMwvjWVRzKVBgqyMky2cjeo7V./Ij87TrfRDukw0oh/9plR1JWMMa', '+252619818501', 'hoteladmin@example.com', 'Admin'),
('Hotel', 'Staff', 'Male', 'hotelstaff', '$2y$10$prW2Mru7YoRPOetabxt9xOwcw2djtolQzYCAnbb8mB8KP0Dw4CBIW', '+252619818501', 'hotelstaff@example.com', 'Staff'),
('Hotel', 'Customer', 'Male', 'hotelcustomer', '$2y$10$MsVEfNTGY6b/S78d3/3SZevxCHhUX4rOHinF0o7eJRSSv0BSk.JO6', '+252619818501', 'hotelcustomer@example.com', 'Customer');

INSERT INTO rooms (room_number, room_name, room_type, price_per_night, guest_capacity, description, facilities, image, image_2, image_3, image_4, video, status) VALUES
('101', 'Sparrow Single', 'Single Room', 25.00, 1, 'A quiet room for one guest with a comfortable single bed, a writing desk and everything needed for a short stay.', 'Free Wi-Fi, Air conditioning, Private bathroom, Desk', 'assets/images/room-single.jpg', 'assets/images/room-single-photo2.jpg', 'assets/images/room-single-photo3.jpg', 'assets/images/room-single-photo4.jpg', 'assets/videos/room-single.mp4', 'Active'),
('102', 'Swallow Single', 'Single Room', 25.00, 1, 'A bright single room close to reception, a practical choice for business travellers.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV', 'assets/images/room-single-2.jpg', 'assets/images/room-single-2-photo2.jpg', 'assets/images/room-single-2-photo3.jpg', 'assets/images/room-single-2-photo4.jpg', 'assets/videos/room-single-2.mp4', 'Active'),
('201', 'Kingfisher Double', 'Double Room', 40.00, 2, 'A spacious double room with a large bed and soft lighting, made for couples or friends.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge', 'assets/images/room-double.jpg', 'assets/images/room-double-photo2.jpg', 'assets/images/room-double-photo3.jpg', 'assets/images/room-double-photo4.jpg', 'assets/videos/room-double.mp4', 'Active'),
('202', 'Bluebird Double', 'Double Room', 40.00, 2, 'A calm double room with a seating corner and a large window.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV, Balcony', 'assets/images/room-double-2.jpg', 'assets/images/room-double-2-photo2.jpg', 'assets/images/room-double-2-photo3.jpg', 'assets/images/room-double-2-photo4.jpg', 'assets/videos/room-double-2.mp4', 'Active'),
('301', 'Heron Deluxe', 'Deluxe Room', 60.00, 3, 'A deluxe room with extra space, a sofa and a refined finish for guests who like more comfort.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge, Sofa, Breakfast', 'assets/images/room-deluxe.jpg', 'assets/images/room-deluxe-photo2.jpg', 'assets/images/room-deluxe-photo3.jpg', 'assets/images/room-deluxe-photo4.jpg', 'assets/videos/room-deluxe.mp4', 'Active'),
('401', 'Royal Falcon Suite', 'VIP Suite', 100.00, 4, 'Our best suite: a separate living area, a king-size bed and room for the whole family.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge, Living room, Breakfast, Room service', 'assets/images/room-suite.jpg', 'assets/images/room-suite-photo2.jpg', 'assets/images/room-suite-photo3.jpg', 'assets/images/room-suite-photo4.jpg', 'assets/videos/room-suite.mp4', 'Active');

INSERT INTO website_content (page_name, section_name, content_key, content_value, content_type, sort_order) VALUES
('global', 'brand', 'hotel_name', 'Royyal Birdis Hotel', 'text', 1),
('global', 'brand', 'logo', 'assets/images/logo.svg', 'image', 2),
('global', 'contact', 'company_email', 'sadamkeyow2@gmail.com', 'text', 1),
('global', 'contact', 'phone', '+252619818501', 'text', 2),
('global', 'contact', 'address', 'Mogadishu, Somalia', 'text', 3),
('global', 'contact', 'opening_hours', 'Reception is open 24 hours, every day', 'text', 4),
('global', 'navigation', 'nav_home', 'Home', 'text', 1),
('global', 'navigation', 'nav_rooms', 'Rooms', 'text', 2),
('global', 'navigation', 'nav_contact', 'Contact Us', 'text', 3),
('global', 'navigation', 'nav_login', 'Login', 'text', 4),
('global', 'navigation', 'nav_register', 'Register', 'text', 5),
('global', 'sidebar', 'sidebar_search_title', 'Find a room', 'text', 1),
('global', 'sidebar', 'sidebar_types_title', 'Room types', 'text', 2),
('global', 'sidebar', 'sidebar_help_title', 'Need help?', 'text', 3),
('global', 'footer', 'footer_about', 'Comfortable rooms, honest prices and simple online booking. You pay at the hotel.', 'textarea', 1),
('global', 'footer', 'footer_copyright', 'Royyal Birdis Hotel. All rights reserved.', 'text', 2),
('home', 'hero', 'hero_title', 'Welcome to Royyal Birdis Hotel', 'text', 1),
('home', 'hero', 'hero_description', 'Choose your room, pick your dates and book in a few minutes. No online payment: you pay when you arrive.', 'textarea', 2),
('home', 'hero', 'hero_image', 'assets/images/hero.jpg', 'image', 3),
('home', 'hero', 'hero_button', 'Book Now', 'text', 4),
('home', 'intro', 'intro_title', 'Your stay, made simple', 'text', 1),
('home', 'intro', 'intro_text', 'Royyal Birdis Hotel offers single, double and deluxe rooms and a VIP suite. Every room has free Wi-Fi, air conditioning and a private bathroom.', 'textarea', 2),
('home', 'headings', 'featured_title', 'Featured rooms', 'text', 1),
('home', 'headings', 'facilities_title', 'Hotel facilities', 'text', 2),
('home', 'facilities', 'facility_wifi', 'Free Wi-Fi in every room', 'facility', 1),
('home', 'facilities', 'facility_reception', '24-hour reception', 'facility', 2),
('home', 'facilities', 'facility_parking', 'Free guest parking', 'facility', 3),
('home', 'facilities', 'facility_breakfast', 'Breakfast for deluxe rooms and suites', 'facility', 4),
('home', 'facilities', 'facility_cleaning', 'Daily room cleaning', 'facility', 5),
('home', 'facilities', 'facility_security', 'Security day and night', 'facility', 6),
('home', 'steps', 'steps_title', 'How booking works', 'text', 1),
('home', 'steps', 'step_1_title', 'Choose a room', 'text', 2),
('home', 'steps', 'step_1_text', 'Select your dates and compare the rooms that are free.', 'textarea', 3),
('home', 'steps', 'step_2_title', 'Send your booking', 'text', 4),
('home', 'steps', 'step_2_text', 'Log in, fill in the short form and see the total price before you submit.', 'textarea', 5),
('home', 'steps', 'step_3_title', 'Pay when you arrive', 'text', 6),
('home', 'steps', 'step_3_text', 'The hotel confirms your booking. You pay at reception, not online.', 'textarea', 7),
('home', 'help', 'help_title', 'Do you need help with your booking?', 'text', 1),
('home', 'help', 'help_text', 'Call reception or write to us. We are here day and night.', 'textarea', 2),
('rooms', 'headings', 'rooms_title', 'Our rooms', 'text', 1),
('rooms', 'headings', 'rooms_intro', 'Select your dates to see which rooms are free, then open a room to see the details and book it.', 'textarea', 2),
('contact', 'headings', 'contact_title', 'Contact us', 'text', 1),
('contact', 'headings', 'contact_intro', 'Do you have a question about a room or a booking? Write to us and we will answer by email.', 'textarea', 2),
('login', 'headings', 'login_title', 'Log in to your account', 'text', 1),
('login', 'headings', 'login_intro', 'Use your username and password to manage your bookings.', 'text', 2),
('register', 'headings', 'register_title', 'Create your account', 'text', 1),
('register', 'headings', 'register_intro', 'Register once, then book a room whenever you like.', 'text', 2);
