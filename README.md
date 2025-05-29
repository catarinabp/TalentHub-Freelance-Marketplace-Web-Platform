# ltw07g07 - "TalentHub"

## Features

**User:**
- [x] Register a new account.
- [x] Log in and out.
- [x] Edit their profile, including their name, username, password, and email.

**Freelancers:**
- [x] List new services, providing details such as category, pricing, delivery time, and service description, along with images or videos.
- [x] Track and manage their offered services.
- [x] Respond to inquiries from clients regarding their services and provide custom offers if needed.
- [x] Mark services as completed once delivered.

**Clients:**
- [x] Browse services using filters like category, price, and rating.
- [x] Engage with freelancers to ask questions or request custom orders.
- [x] Hire freelancers and proceed to checkout (simulate payment process).
- [x] Leave ratings and reviews for completed services.

**Admins:**
- [x] Elevate a user to admin status.
- [x] Introduce new service categories and other pertinent entities.
- [x] Oversee and ensure the smooth operation of the entire system.

**Extra:**
- [x] "About Us" section introducing the platform’s purpose and values.
- [x] "Terms and Conditions" page for user and freelancer agreement upon registration.
- [x] Responsive layout for across a variety of screen sizes.
- [x] Live search with autocomplete
- [x] Dynamic pricing (base + urgency fees)
- [x] Animated page transitions and hover effects


## Running

    sqlite3 database/database.db < database/database.sql
    php -S localhost:9000

## Credentials

> Use the following test accounts to log in:

- Client Profile: maria@gmail.com/maria123
- Freelancer Profile: freelancer2@gmail.com/LTW123
- Admin Profile: admin@gmail.com/admin


# TalentHub - Freelance Marketplace Platform

TalentHub is a comprehensive freelance marketplace web platform developed as part of the Web Languages and Technologies (LTW) course, 2024/25. This platform connects freelancers and clients, enabling seamless service listing, browsing, communication, and transaction completion with robust search capabilities and user feedback mechanisms.

## Design & Mockups

- **Figma Mockup**: [View Interactive Prototype](https://www.figma.com/proto/ed6I3j7JBZyoiY62Q4MYVZ/up202305013's-team-library?node-id=0-1&t=uFa8xeb67cH8BAia-1)
- **Project Flow**: ![Project's mockup flow](imagens/Project's%20Mochup%20flow.png)

## Technology Stack

### Frontend
- Semantic HTML5 for accessible structure
- Custom CSS with modern features (Flexbox, Grid, clamp() for responsive typography)
- JavaScript for dynamic interactions
- AJAX/JSON for seamless data loading

### Backend
- PHP with PDO for database operations
- SQLite for data storage

### Design System
- Fully responsive layout (mobile/tablet/desktop)
- Adaptive component system:
    * Service cards grid
    * Search filters rearrangement
- CSS micro-interactions:
    * Button hover states

## Features

### User Types
- **Freelancers**: Offer services and manage listings
- **Clients**: Browse, inquire about, and purchase services
- **Admins**: Manage platform operations

### Core Functionality

#### All Users
- Account registration and authentication
- Profile management (name, username, password, email)
- Role switching between freelancer and client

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

## Security Implementation

### Implemented Protections
✅ **SQL Injection Prevention**
- PDO prepared statements used in 100% of database queries
- Parameterized queries for all user inputs

✅ **Authentication Security**
- bcrypt password hashing via `password_hash()`

✅ **Input Validation**
- Server-side validation for email formats
- Sanitization of all displayed user-generated content

### Prerequisites
- PHP 7.4 or higher
- SQLite 3
- Git

## Design Evolution & Development Process

### Phase 1: Precision Implementation
- Faithfully replicated Figma mockups for desktop
- Fixed-width layouts with pixel-perfect spacing
- Desktop-centric interaction patterns

### Phase 2: Responsive Transformation
We initially built the platform to match the mockup precisely on desktop fullscreen, which unfortunately made it unusable on smaller screens. This led to a complete CSS architecture overhaul:

**Complete Redesign:**
- Restructured a significant portion of the styles
- Made the layout properly responsive
- Enabled the platform to adapt across various screen sizes

## Authors
- Ana Catarina Patrício | up202107383
- Hugo André Afonso Ribeiro | up202304496
- Joana Couto Salgado | up202305013