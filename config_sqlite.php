<?php
// SQLite Database configuration for Practice 11 - Student Data Management System
class Database {
    private $db_file = "student_management.db";
    private $conn = null;

    public function getConnection() {
        if ($this->conn === null) {
            try {
                $this->conn = new PDO("sqlite:" . __DIR__ . "/" . $this->db_file);
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                
                // Create tables if they don't exist
                $this->createTables();
                
                // Check if we need sample data
                $stmt = $this->conn->query("SELECT COUNT(*) as count FROM students");
                $result = $stmt->fetch();
                if ($result['count'] == 0) {
                    $this->insertSampleData();
                }
                
            } catch (PDOException $exception) {
                echo "Connection failed: " . $exception->getMessage();
                die();
            }
        }
        return $this->conn;
    }

    private function createTables() {
        try {
            // Create departments table
            $this->conn->exec("CREATE TABLE IF NOT EXISTS departments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(100) NOT NULL UNIQUE,
                code VARCHAR(10) NOT NULL UNIQUE,
                head VARCHAR(100),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");

            // Create courses table
            $this->conn->exec("CREATE TABLE IF NOT EXISTS courses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(100) NOT NULL,
                code VARCHAR(20) NOT NULL,
                credits INTEGER DEFAULT 3,
                department_id INTEGER,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (department_id) REFERENCES departments(id)
            )");

            // Create students table
            $this->conn->exec("CREATE TABLE IF NOT EXISTS students (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id VARCHAR(20) NOT NULL UNIQUE,
                first_name VARCHAR(50) NOT NULL,
                last_name VARCHAR(50) NOT NULL,
                email VARCHAR(100) NOT NULL UNIQUE,
                phone VARCHAR(20),
                address TEXT,
                date_of_birth DATE,
                admission_date DATE NOT NULL,
                graduation_year INTEGER,
                gpa DECIMAL(3,2) DEFAULT 0.00,
                status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'graduated', 'suspended')),
                department_id INTEGER,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (department_id) REFERENCES departments(id)
            )");

            // Create student_courses table (many-to-many relationship)
            $this->conn->exec("CREATE TABLE IF NOT EXISTS student_courses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER,
                course_id INTEGER,
                semester VARCHAR(20),
                year INTEGER,
                grade VARCHAR(2),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id),
                FOREIGN KEY (course_id) REFERENCES courses(id),
                UNIQUE(student_id, course_id, semester, year)
            )");

        } catch (PDOException $e) {
            echo "Error creating tables: " . $e->getMessage();
        }
    }

    private function insertSampleData() {
        try {
            // Insert departments
            $departments = [
                ['Computer Science', 'CS', 'Dr. Smith'],
                ['Business Administration', 'BBA', 'Dr. Johnson'],
                ['Engineering', 'ENG', 'Dr. Williams'],
                ['Mathematics', 'MATH', 'Dr. Brown']
            ];

            $stmt = $this->conn->prepare("INSERT INTO departments (name, code, head) VALUES (?, ?, ?)");
            foreach ($departments as $dept) {
                $stmt->execute($dept);
            }

            // Insert courses
            $courses = [
                ['Introduction to Programming', 'CS101', 3, 1],
                ['Data Structures', 'CS201', 4, 1],
                ['Database Systems', 'CS301', 3, 1],
                ['Business Management', 'BBA101', 3, 2],
                ['Marketing', 'BBA201', 3, 2],
                ['Engineering Mathematics', 'ENG101', 4, 3],
                ['Calculus I', 'MATH101', 4, 4],
                ['Statistics', 'MATH201', 3, 4]
            ];

            $stmt = $this->conn->prepare("INSERT INTO courses (name, code, credits, department_id) VALUES (?, ?, ?, ?)");
            foreach ($courses as $course) {
                $stmt->execute($course);
            }

            // Insert sample students
            $students = [
                ['STU001', 'John', 'Doe', 'john.doe@email.com', '123-456-7890', '123 Main St', '2000-01-15', '2022-09-01', 2026, 3.75, 'active', 1],
                ['STU002', 'Jane', 'Smith', 'jane.smith@email.com', '123-456-7891', '456 Oak Ave', '1999-03-22', '2022-09-01', 2026, 3.85, 'active', 1],
                ['STU003', 'Bob', 'Johnson', 'bob.johnson@email.com', '123-456-7892', '789 Pine St', '2001-07-10', '2023-09-01', 2027, 3.60, 'active', 2],
                ['STU004', 'Alice', 'Williams', 'alice.williams@email.com', '123-456-7893', '321 Elm St', '2000-11-05', '2022-09-01', 2026, 3.90, 'active', 3],
                ['STU005', 'Charlie', 'Brown', 'charlie.brown@email.com', '123-456-7894', '654 Maple Ave', '1999-12-18', '2021-09-01', 2025, 3.70, 'active', 4]
            ];

            $stmt = $this->conn->prepare("INSERT INTO students (student_id, first_name, last_name, email, phone, address, date_of_birth, admission_date, graduation_year, gpa, status, department_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($students as $student) {
                $stmt->execute($student);
            }

            // Insert some student-course relationships
            $enrollments = [
                [1, 1, 'Fall', 2022, 'A'],
                [1, 2, 'Spring', 2023, 'B+'],
                [2, 1, 'Fall', 2022, 'A-'],
                [2, 3, 'Spring', 2023, 'A'],
                [3, 4, 'Fall', 2023, 'B'],
                [4, 6, 'Fall', 2022, 'A'],
                [5, 7, 'Fall', 2021, 'B+']
            ];

            $stmt = $this->conn->prepare("INSERT INTO student_courses (student_id, course_id, semester, year, grade) VALUES (?, ?, ?, ?, ?)");
            foreach ($enrollments as $enrollment) {
                $stmt->execute($enrollment);
            }

        } catch (PDOException $e) {
            echo "Error inserting sample data: " . $e->getMessage();
        }
    }
}

// Student Manager class (simplified version)
class StudentManager {
    private $conn;

    public function __construct($database) {
        $this->conn = $database->getConnection();
    }

    public function getStatistics() {
        try {
            $stats = [];
            
            // Total students
            $stmt = $this->conn->query("SELECT COUNT(*) as total FROM students");
            $stats['total_students'] = $stmt->fetch()['total'];
            
            // Active students
            $stmt = $this->conn->query("SELECT COUNT(*) as active FROM students WHERE status = 'active'");
            $stats['active_students'] = $stmt->fetch()['active'];
            
            // Total departments
            $stmt = $this->conn->query("SELECT COUNT(*) as total FROM departments");
            $stats['total_departments'] = $stmt->fetch()['total'];
            
            // Average GPA
            $stmt = $this->conn->query("SELECT AVG(gpa) as avg_gpa FROM students WHERE status = 'active'");
            $stats['average_gpa'] = round($stmt->fetch()['avg_gpa'], 2);
            
            return $stats;
        } catch (PDOException $e) {
            return [
                'total_students' => 0,
                'active_students' => 0,
                'total_departments' => 0,
                'average_gpa' => 0.00
            ];
        }
    }

    public function getStudents($search = '', $department = '', $status = '', $limit = 10, $offset = 0) {
        try {
            $query = "SELECT s.*, d.name as department_name, d.code as department_code 
                     FROM students s 
                     LEFT JOIN departments d ON s.department_id = d.id";
            
            $conditions = [];
            $params = [];
            
            if (!empty($search)) {
                $conditions[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_id LIKE ? OR s.email LIKE ?)";
                $searchParam = "%$search%";
                $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
            }
            
            if (!empty($department)) {
                $conditions[] = "s.department_id = ?";
                $params[] = $department;
            }
            
            if (!empty($status)) {
                $conditions[] = "s.status = ?";
                $params[] = $status;
            }
            
            if (!empty($conditions)) {
                $query .= " WHERE " . implode(" AND ", $conditions);
            }
            
            $query .= " ORDER BY s.created_at DESC";
            
            if ($limit > 0) {
                $query .= " LIMIT ? OFFSET ?";
                $params[] = $limit;
                $params[] = $offset;
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getDepartments() {
        try {
            $stmt = $this->conn->query("SELECT * FROM departments ORDER BY name");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }
}

// Initialize database connection
$db = new Database();
?>
