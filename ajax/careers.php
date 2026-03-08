<?php
require_once '../app/config.php';
require_once '../app/helpers.php';
require_once '../modules/careers.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

$response = ['success' => false, 'message' => ''];

switch ($action) {
    // Get vacancy by ID (for AJAX)
    case 'get_vacancy':
        $id = intval($_POST['id'] ?? 0);
        $vacancy = getVacancyById($id);
        
        if ($vacancy) {
            $response['success'] = true;
            $response['data'] = $vacancy;
        } else {
            $response['message'] = 'Vacancy not found.';
        }
        break;
    
    // Get all vacancies (for frontend)
    case 'get_vacancies':
        $vacancies = getAllVacancies(true);
        $response['success'] = true;
        $response['data'] = $vacancies;
        break;
    
    // Submit job application
    case 'submit_application':
        // Validate required fields
        if (empty($_POST['full_name']) || empty($_POST['email']) || empty($_POST['vacancy_id'])) {
            $response['message'] = 'Please fill in all required fields.';
            break;
        }
        
        // Validate email
        if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'Please enter a valid email address.';
            break;
        }
        
        // Check if file was uploaded
        if (empty($_FILES['resume']['name'])) {
            $response['message'] = 'Please upload your resume.';
            break;
        }
        
        // Submit application
        $data = [
            'vacancy_id' => intval($_POST['vacancy_id']),
            'full_name' => cleanInput($_POST['full_name']),
            'email' => cleanInput($_POST['email']),
            'phone' => cleanInput($_POST['phone'] ?? ''),
            'linkedin_url' => cleanInput($_POST['linkedin_url'] ?? ''),
            'portfolio_url' => cleanInput($_POST['portfolio_url'] ?? ''),
            'cover_letter' => cleanInput($_POST['cover_letter'] ?? '')
        ];
        
        if (submitApplication($data, $_FILES['resume'])) {
            $response['success'] = true;
            $response['message'] = 'Your application has been submitted successfully! We will review it and get back to you soon.';
        } else {
            $response['message'] = 'Failed to submit application. Please try again.';
        }
        break;
    
    // Update vacancy status (AJAX toggle)
    case 'toggle_status':
        $id = intval($_POST['id'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $db = getDB();
        $stmt = $db->prepare("UPDATE vacancies SET is_active = ? WHERE id = ?");
        $stmt->bind_param("ii", $is_active, $id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Status updated successfully.';
        } else {
            $response['message'] = 'Failed to update status.';
        }
        break;
    
    // Update resume status (AJAX)
    case 'update_resume_status':
        $id = intval($_POST['id'] ?? 0);
        $status = cleanInput($_POST['status'] ?? '');
        
        if (updateResumeStatus($id, $status)) {
            $response['success'] = true;
            $response['message'] = 'Status updated successfully.';
        } else {
            $response['message'] = 'Failed to update status.';
        }
        break;
    
    // Delete vacancy
    case 'delete_vacancy':
        $id = intval($_POST['id'] ?? 0);
        
        if (deleteVacancy($id)) {
            $response['success'] = true;
            $response['message'] = 'Vacancy deleted successfully.';
        } else {
            $response['message'] = 'Failed to delete vacancy.';
        }
        break;
    
    // Delete resume
    case 'delete_resume':
        $id = intval($_POST['id'] ?? 0);
        
        if (deleteResume($id)) {
            $response['success'] = true;
            $response['message'] = 'Application deleted successfully.';
        } else {
            $response['message'] = 'Failed to delete application.';
        }
        break;
    
    default:
        $response['message'] = 'Invalid action.';
        break;
}

echo json_encode($response);
exit;
