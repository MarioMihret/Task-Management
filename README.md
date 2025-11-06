# Task Management System

A comprehensive task management system built with **Laravel** (Backend) and **Vue.js** (Frontend), featuring JWT authentication, real-time updates via WebSockets, and a clean black & white UI design.

## 🚀 Features

### Core Functionality
- **CRUD Operations**: Complete Create, Read, Update, and Delete functionality for tasks
- **JWT Authentication**: Secure token-based authentication system
- **Real-time Updates**: Live task updates using Laravel Echo and Pusher
- **Task Management**: 
  - Priority levels (Low, Medium, High, Urgent)
  - Status tracking (To Do, In Progress, Review, Completed, Cancelled)
  - Due dates and overdue tracking
  - Task assignment to users
  - Tags for categorization
  - Comments system

### User Interface
- **Modern Black & White Theme**: Clean, minimalist design focusing on usability
- **Responsive Design**: Works seamlessly on desktop, tablet, and mobile devices
- **Two View Modes**: 
  - List view for detailed task overview
  - Board view (Kanban-style) for visual task management
- **Drag & Drop**: Reorganize tasks easily in board view
- **Real-time Notifications**: Instant updates when tasks change

### Additional Features
- **User Management**: Admin panel for managing users
- **Activity Logging**: Track all actions performed on tasks
- **Dashboard Analytics**: Visual statistics and metrics
- **Search & Filtering**: Advanced search with multiple filter options
- **Role-based Access**: Admin and regular user roles

## 🛠 Tech Stack

### Backend (Laravel)
- **Laravel 10.x**: PHP framework
- **MySQL**: Database
- **JWT Auth**: Authentication via `tymon/jwt-auth`
- **Pusher**: Real-time broadcasting
- **Laravel Echo**: WebSocket client

### Frontend (Vue.js)
- **Vue 3**: JavaScript framework with Composition API
- **Vue Router**: SPA routing
- **Pinia**: State management
- **Axios**: HTTP client
- **Vite**: Build tool
- **Vue Toastification**: Toast notifications
- **Vue Draggable Plus**: Drag and drop functionality

## 📦 Installation

### Prerequisites
- PHP >= 8.1
- Composer
- Node.js >= 16.x
- npm or yarn
- MySQL
- Pusher account (for real-time features)

### Backend Setup

1. Navigate to the backend directory:
```bash
cd backend
```

2. Install PHP dependencies:
```bash
composer install
```

3. Copy the environment file:
```bash
cp .env.example .env
```

4. Configure your database in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=task_management
DB_USERNAME=root
DB_PASSWORD=
```

5. Configure Pusher credentials in `.env`:
```env
PUSHER_APP_ID=your-pusher-app-id
PUSHER_APP_KEY=your-pusher-key
PUSHER_APP_SECRET=your-pusher-secret
PUSHER_APP_CLUSTER=mt1
```

6. Generate application key:
```bash
php artisan key:generate
```

7. Generate JWT secret:
```bash
php artisan jwt:secret
```

8. Run database migrations:
```bash
php artisan migrate
```

9. (Optional) Seed the database with sample data:
```bash
php artisan db:seed
```

10. Start the Laravel development server:
```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

### Frontend Setup

1. Navigate to the frontend directory:
```bash
cd frontend
```

2. Install dependencies:
```bash
npm install
```

3. Create a `.env` file and configure the API URL:
```env
VITE_API_URL=http://localhost:8000
VITE_PUSHER_APP_KEY=your-pusher-key
VITE_PUSHER_APP_CLUSTER=mt1
```

4. Start the development server:
```bash
npm run dev
```

The application will be available at `http://localhost:3000`

## 🚀 Production Deployment

### Backend Deployment

1. Set environment to production:
```bash
APP_ENV=production
APP_DEBUG=false
```

2. Optimize for production:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

3. Set up a queue worker for background jobs:
```bash
php artisan queue:work
```

### Frontend Deployment

1. Build for production:
```bash
npm run build
```

2. Deploy the `dist` folder to your web server

## 📝 API Documentation

### Authentication Endpoints
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - Login user
- `POST /api/auth/logout` - Logout user
- `GET /api/auth/me` - Get current user
- `PUT /api/auth/profile` - Update user profile

### Task Endpoints
- `GET /api/tasks` - List all tasks
- `POST /api/tasks` - Create new task
- `GET /api/tasks/{id}` - Get task details
- `PUT /api/tasks/{id}` - Update task
- `DELETE /api/tasks/{id}` - Delete task
- `GET /api/tasks/statistics` - Get task statistics

### Comment Endpoints
- `GET /api/tasks/{taskId}/comments` - List comments
- `POST /api/tasks/{taskId}/comments` - Add comment
- `PUT /api/tasks/{taskId}/comments/{id}` - Update comment
- `DELETE /api/tasks/{taskId}/comments/{id}` - Delete comment

## 🏗 Project Structure

```
task-management-system/
├── backend/                 # Laravel backend
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   └── Middleware/
│   │   ├── Models/
│   │   └── Events/
│   ├── database/
│   │   └── migrations/
│   ├── routes/
│   └── config/
│
└── frontend/                # Vue.js frontend
    ├── src/
    │   ├── components/      # Reusable components
    │   ├── views/          # Page components
    │   ├── layouts/        # Layout components
    │   ├── stores/         # Pinia stores
    │   ├── services/       # API services
    │   ├── router/         # Vue Router config
    │   └── styles/         # Global styles
    └── public/
```

## 🎨 Design Principles

### Clean Architecture
- **Separation of Concerns**: Clear separation between UI, business logic, and data layers
- **Modular Design**: Components are self-contained and reusable
- **RESTful API**: Following REST principles for API design
- **State Management**: Centralized state management with Pinia

### UI/UX Design
- **Minimalist Black & White Theme**: Focus on content, not decoration
- **Consistent Visual Language**: Uniform spacing, typography, and components
- **Responsive Layout**: Mobile-first design approach
- **Accessibility**: Semantic HTML and ARIA labels where needed

### Code Quality
- **Clean Code**: Readable, maintainable, and well-documented code
- **DRY Principle**: Avoiding code duplication
- **Error Handling**: Comprehensive error handling and user feedback
- **Security**: JWT authentication, input validation, and SQL injection prevention

## 🔒 Security Features

- JWT token-based authentication
- Password hashing with bcrypt
- CORS middleware for API protection
- Input validation on both frontend and backend
- SQL injection prevention via Eloquent ORM
- XSS protection

## 🤝 Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📄 License

This project is open source and available under the MIT License.

## 👨‍💻 Developer

Built with ❤️ as a demonstration of full-stack development skills using Laravel and Vue.js.

## 🎯 Future Enhancements

- [ ] File attachments for tasks
- [ ] Task templates
- [ ] Recurring tasks
- [ ] Email notifications
- [ ] Dark mode toggle
- [ ] Export tasks to PDF/Excel
- [ ] Calendar integration
- [ ] Mobile applications (iOS/Android)
- [ ] Advanced reporting and analytics
- [ ] Team collaboration features
- [ ] Time tracking
- [ ] Subtasks and dependencies
