# ltw07g07 - "TalentHub"

## Features

**User:**
- [x] Register a new account.
- [x] Log in and out.
- [x] Edit their profile, including their name, username, password, and email.

**Freelancers:**
- [x] List new services, providing details such as category, pricing, delivery time, and service description, along with images or videos.
- [ ] Track and manage their offered services.
- [x] Respond to inquiries from clients regarding their services and provide custom offers if needed.
- [ ] Mark services as completed once delivered.

**Clients:**
- [x] Browse services using filters like category, price, and rating.
- [x] Engage with freelancers to ask questions or request custom orders.
- [ ] Hire freelancers and proceed to checkout (simulate payment process).
- [ ] Leave ratings and reviews for completed services.

**Admins:**
- [ ] Elevate a user to admin status.
- [ ] Introduce new service categories and other pertinent entities.
- [ ] Oversee and ensure the smooth operation of the entire system.

**Extra:**
- [x] "About Us" section introducing the platform’s purpose and values.
- [x] "Terms and Conditions" page for user and freelancer agreement upon registration.
- [x] Responsive layout for across a variety of screen sizes.

## Running

    sqlite3 database/database.db < database/database.sql
    php -S localhost:9000

## Credentials

> Use the following test accounts to log in:

- admin/p4s5w0rd
- johndoe/1234


# Project Documentation

TalentHub is a freelance marketplace web platform developed as part of the Web Languages and Technologies (LTW) course, 2024/25.

## Project Overview

This platform connects freelancers and clients, allowing users to list services, browse offerings, communicate, and complete transactions in a seamless experience. The system features robust search capabilities, detailed service descriptions, and user feedback mechanisms.

- Link for the project's mockup: https://www.figma.com/proto/ed6I3j7JBZyoiY62Q4MYVZ/up202305013's-team-library?node-id=0-1&t=uFa8xeb67cH8BAia-1

- Screenshot with the flow of the project's mockup of the main pages:
![Project's mochup flow](imagens/Project's%20Mochup%20flow.png)


## Features

### User Types
- **Freelancers**: Can offer services and manage their listings
- **Clients**: Can browse, inquire about, and purchase services
- **Admins**: Can manage the platform operations

### Core Functionality

#### All Users
- Account registration and authentication
- Profile management (name, username, password, email)
- Switching between freelancer and client roles

#### Freelancers
- Service listing with detailed information (category, pricing, delivery time, description)
- Media support for service listings (images/videos)
- Service management dashboard
- Client inquiry response system
- Service fulfillment tracking

#### Clients
- Advanced service browsing with filters (category, price, rating)
- Direct communication with freelancers
- Service purchasing and checkout
- Rating and review system for completed services

#### Admins
- User role management
- Category management
- System oversight and maintenance

## Technology Stack

- **Frontend**: HTML, CSS, JavaScript
- **Backend**: PHP
- **Database**: SQLite with PDO
- **Communication**: AJAX/JSON for asynchronous updates

## Security Implementation

The project includes key security practices:

- [x] Protection against SQL injection using prepared statements (via PDO)
- [x] Secure password storage using hashing (`password_hash`)
- [ ] XSS prevention (input/output sanitization not fully implemented)
- [ ] CSRF protection (anti-CSRF tokens not implemented)
- [x] Basic input validation (e.g., email format check)

## Setup and Installation

### Prerequisites
- PHP 7.4 or higher
- SQLite 3
- Git

## About the CSS files
At first, we built the platform to match the mockup as closely as possible, aiming for pixel-perfect precision on desktop fullscreen. While that approach helped us stay true to the design, it unfortunately made the platform unusable on smaller screens or different devices.

After realizing the limitation, we decided to rework the CSS from scratch to make the layout responsive. This meant restructuring a good portion of the styles, but in the end, it allowed the platform to properly adapt across a variety of screen sizes.

## Additional Features (Ideas)
- Rating and review system (still not implemented)
- Promotional features for service visibility (still not implemented)
- Analytics dashboard for freelancers (still not implemented)
- Multi-currency support (still not implemented)
- Custom order requests (still not implemented)
- API for third-party integration (still not implemented)
- Dynamic pricing system (still not implemented)
- User preferences and personalized searches (still not implemented)
- Dispute resolution system (still not implemented)
- Premium subscription model (still not implemented)

## Authors
- Ana Catarina Patrício | up202107383
- Hugo André Afonso Ribeiro | up202304496
- Joana Couto Salgado | up202305013

