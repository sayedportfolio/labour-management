# Labour Management System - Super Admin Frontend

A modern React-based frontend for the Labour Management System Super Admin Panel.

## Features

- **Dashboard**: Overview with stats, recent activity, and quick actions
- **User Management**: CRUD operations for system users
- **Company Management**: CRUD operations for registered companies
- **Role Management**: Manage user roles and permissions
- **Subscription Plans**: Manage subscription plans for companies
- **Audit Logs**: Track system activities and user actions
- **Payment Credentials**: Manage payment gateway credentials
- **Settings**: System configuration management

## Tech Stack

- **React 18** with functional components and hooks
- **Tailwind CSS** for styling
- **React Router** for navigation
- **Axios** for API calls
- **Lucide React** for icons

## Getting Started

### Prerequisites

- Node.js 18+
- npm or yarn

### Installation

```bash
# Navigate to frontend directory
cd frontend

# Install dependencies
npm install
```

### Development

```bash
# Start development server
npm run dev
```

The app will be available at `http://localhost:5173`

### Production Build

```bash
# Create production build
npm run build
```

## Project Structure

```
frontend/
├── src/
│   ├── components/
│   │   ├── layout/      # Layout components (Sidebar, Navbar, Layout)
│   │   └── ui/          # Reusable UI components
│   ├── context/         # React context providers
│   ├── pages/           # Page components
│   ├── services/        # API services
│   ├── App.jsx         # Main app component
│   ├── main.jsx        # Entry point
│   └── index.css       # Global styles
├── index.html
├── package.json
├── vite.config.js
└── tailwind.config.js
```

## API Configuration

The frontend connects to the Laravel backend API. Configure the API URL in:

- `.env` file: `VITE_API_URL=/api/v1`

## Default Login Credentials

- Email: admin@labourmanagement.com
- Password: admin123
