# TalentHub, The Freelance Marketplace Platform

We developed a web platform that facilitates the offering and hiring of freelance services, within the Web Languages and Technologies (LTW) course 2024/25.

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

- Protection against SQL injection using prepared statements
- XSS attack prevention through input/output sanitization
- CSRF protection with anti-CSRF tokens
- Secure password storage with proper hashing and salting

## Setup and Installation

### Prerequisites
- PHP 7.4 or higher
- SQLite 3
- Git

## About the CSS file
Currently, this platform is optimized for desktop use in fullscreen mode. While developing the interface, we prioritized pixel-perfect alignment with the original mockup, which meant we didn’t get to fully adapt the design for other screen sizes.

We’re aware that adapting the platform for various devices and screen sizes is an important step, and given more time, enhancing its responsiveness would be a key next phase.

Thank you for understanding!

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

