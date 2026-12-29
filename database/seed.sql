-- Royyal Birdis Hotel - DEMONSTRATION data (rooms and website texts only)
-- No user accounts are stored here. The administrator is created with
-- scripts/create_admin.php, customers register themselves.

SET NAMES utf8mb4;

INSERT INTO rooms (room_number, room_name, room_type, price_per_night, guest_capacity, description, facilities, image, status) VALUES
('101', 'Sparrow Single', 'Single Room', 25.00, 1, 'A quiet room for one guest with a comfortable single bed, a writing desk and everything needed for a short stay.', 'Free Wi-Fi, Air conditioning, Private bathroom, Desk', 'assets/images/room-single.jpg', 'Active'),
('102', 'Swallow Single', 'Single Room', 25.00, 1, 'A bright single room close to reception, a practical choice for business travellers.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV', 'assets/images/room-single-2.jpg', 'Active'),
('201', 'Kingfisher Double', 'Double Room', 40.00, 2, 'A spacious double room with a large bed and soft lighting, made for couples or friends.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge', 'assets/images/room-double.jpg', 'Active'),
('202', 'Bluebird Double', 'Double Room', 40.00, 2, 'A calm double room with a seating corner and a large window.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV, Balcony', 'assets/images/room-double-2.jpg', 'Active'),
('301', 'Heron Deluxe', 'Deluxe Room', 60.00, 3, 'A deluxe room with extra space, a sofa and a refined finish for guests who like more comfort.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge, Sofa, Breakfast', 'assets/images/room-deluxe.jpg', 'Active'),
('401', 'Royal Falcon Suite', 'VIP Suite', 100.00, 4, 'Our best suite: a separate living area, a king-size bed and room for the whole family.', 'Free Wi-Fi, Air conditioning, Private bathroom, TV, Fridge, Living room, Breakfast, Room service', 'assets/images/room-suite.jpg', 'Active');

INSERT INTO website_content (page_name, section_name, content_key, content_value, content_type, sort_order) VALUES
('global', 'brand', 'hotel_name', 'Royyal Birdis Hotel', 'text', 1),
('global', 'brand', 'logo', 'assets/images/logo.svg', 'image', 2),
('global', 'brand', 'tagline', 'A calm place to land', 'text', 3),
('global', 'contact', 'company_email', 'sadamkeyow2@gmail.com', 'text', 1),
('global', 'contact', 'phone', '+252 00 000 0000 (demo number)', 'text', 2),
('global', 'contact', 'address', 'Demo address, Mogadishu, Somalia', 'text', 3),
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
('global', 'footer', 'footer_copyright', 'Royyal Birdis Hotel. University coursework project.', 'text', 2),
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
('rooms', 'headings', 'rooms_title', 'Our rooms', 'text', 1),
('rooms', 'headings', 'rooms_intro', 'Select your dates to see which rooms are free, then open a room to see the details and book it.', 'textarea', 2),
('contact', 'headings', 'contact_title', 'Contact us', 'text', 1),
('contact', 'headings', 'contact_intro', 'Do you have a question about a room or a booking? Write to us and we will answer by email.', 'textarea', 2),
('login', 'headings', 'login_title', 'Log in to your account', 'text', 1),
('login', 'headings', 'login_intro', 'Use your username and password to manage your bookings.', 'text', 2),
('register', 'headings', 'register_title', 'Create your account', 'text', 1),
('register', 'headings', 'register_intro', 'Register once, then book a room whenever you like.', 'text', 2);
