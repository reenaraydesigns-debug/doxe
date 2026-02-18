<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IKWORX Construction - Application Form</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a3b4f;      /* Deep Construction Blue */
            --secondary-color: #e67e22;    /* Construction Orange */
            --accent-color: #c0392b;       /* Brick Red */
            --success-color: #27ae60;      /* Green */
            --warning-color: #f39c12;      /* Warning Yellow */
            --concrete-gray: #7f8c8d;      /* Concrete Gray */
            --steel-blue: #3498db;          /* Steel Blue */
        }
        
        body {
            background: linear-gradient(135deg, #1a3b4f 0%, #2c3e50 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding: 20px 0;
        }
        
        .application-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            overflow: hidden;
            border-top: 4px solid var(--secondary-color);
        }
        
        .application-header {
            background: linear-gradient(135deg, var(--primary-color), #2c3e50);
            color: white;
            padding: 30px;
            position: relative;
        }
        
        .application-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: repeating-linear-gradient(45deg, rgba(255,255,255,0.02) 0px, rgba(255,255,255,0.02) 10px, transparent 10px, transparent 20px);
            pointer-events: none;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .logo {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            border: 3px solid var(--secondary-color);
        }
        
        .logo-img {
            max-width: 60px;
            max-height: 60px;
            border-radius: 50%;
        }
        
        .logo-text {
            flex: 1;
        }
        
        .logo-tagline {
            font-size: 1.1rem;
            font-weight: 300;
            opacity: 0.9;
        }
        
        .logo-motto {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--secondary-color);
        }
        
        .header-content h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .header-content .lead {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .progress-container {
            background: #f8f9fa;
            padding: 20px;
            display: none;
            border-bottom: 1px solid #dee2e6;
        }
        
        .progress {
            height: 20px;
            border-radius: 10px;
            background: #e9ecef;
        }
        
        .progress-bar {
            border-radius: 10px;
            background: linear-gradient(45deg, var(--success-color), #2ecc71);
        }
        
        .application-form {
            padding: 30px;
        }
        
        .form-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            border-left: 4px solid var(--secondary-color);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .form-section:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(230, 126, 34, 0.15);
        }
        
        .section-title {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--secondary-color);
        }
        
        .section-title i {
            color: var(--secondary-color);
        }
        
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }
        
        .required-label::after {
            content: " *";
            color: var(--accent-color);
        }
        
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(230, 126, 34, 0.25);
        }
        
        .form-check-input:checked {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .error-message {
            color: var(--accent-color);
            font-size: 0.875rem;
            margin-top: 5px;
            display: none;
        }
        
        .conditional-field {
            display: none;
            background: white;
            padding: 15px;
            border-radius: 8px;
            border-left: 3px solid var(--warning-color);
        }
        
        .file-requirements {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--secondary-color), #d35400);
            border: none;
            border-radius: 8px;
            padding: 15px 30px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(230, 126, 34, 0.4);
            background: linear-gradient(135deg, #d35400, var(--secondary-color));
        }
        
        .form-check {
            margin-bottom: 10px;
        }
        
        .form-check-label {
            cursor: pointer;
        }
        
        .form-control[type="file"] {
            padding: 10px;
        }
        
        #skills {
            border-radius: 8px;
        }
        
        #skills option {
            padding: 8px 12px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        #skills option:hover {
            background-color: var(--secondary-color);
            color: white;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .form-section {
            animation: fadeInUp 0.5s ease-out;
        }
        
        @media (max-width: 768px) {
            .application-container {
                margin: 10px;
                border-radius: 10px;
            }
            
            .application-header {
                padding: 20px;
            }
            
            .header-content h1 {
                font-size: 2rem;
            }
            
            .application-form {
                padding: 20px;
            }
            
            .logo-container {
                flex-direction: column;
                text-align: center;
            }
            
            .logo {
                margin-right: 0;
                margin-bottom: 15px;
            }
        }
        
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--secondary-color);
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #d35400;
        }
        
        .success-message {
            background: linear-gradient(135deg, var(--success-color), #2ecc71);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin: 20px 0;
            display: none;
        }
        
        .char-counter {
            font-size: 0.8rem;
            color: #6c757d;
            text-align: right;
            margin-top: 5px;
        }
        
        .construction-badge {
            display: inline-block;
            background: var(--secondary-color);
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            margin-left: 10px;
        }
        
        .file-info {
            font-size: 0.85rem;
            color: var(--primary-color);
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="application-container">
        <!-- Application Header -->
        <div class="application-header">
            <div class="logo-container">
                <div class="logo">
                    <img class="logo-img" src="./logo/construction-logo.jpg" alt="IKWORX Construction Logo" onerror="this.src='https://via.placeholder.com/60x60/e67e22/ffffff?text=IKW'">
                </div>
                <div class="logo-text">
                    <div class="logo-tagline">BUILDING EXCELLENCE TOGETHER</div>
                    <div class="logo-motto">STRONG FOUNDATIONS, BRIGHT FUTURES</div>
                </div>
            </div>
            
            <div class="header-content">
                <h1>IKWORX Construction <span class="construction-badge">WE'RE HIRING</span></h1>
                <p class="lead">Join our team of skilled construction professionals</p>
            </div>
        </div>
        
        <!-- Progress Bar -->
        <div class="progress-container" id="progressContainer">
            <div class="progress">
                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%" id="progressBar"></div>
            </div>
            <p class="text-center mt-2" id="progressText">Processing your application...</p>
        </div>
        
        <!-- Success Message -->
        <div class="success-message" id="successMessage">
            <i class="fas fa-check-circle fa-3x mb-3"></i>
            <h3>Application Submitted Successfully!</h3>
            <p>Thank you for applying to IKWORX Construction. We'll review your application and get back to you soon.</p>
        </div>
        
        <!-- Application Form -->
        <div class="application-form" id="applicationForm">
            <form id="jobApplicationForm" action="submit.php" method="POST" enctype="multipart/form-data">
                <!-- Personal Information Section -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-user me-2"></i>Personal Information</h3>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="firstName" class="form-label required-label">First Name</label>
                            <input type="text" class="form-control" id="firstName" name="firstName" required>
                            <div class="error-message" id="firstNameError">Please enter your first name</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="lastName" class="form-label required-label">Last Name</label>
                            <input type="text" class="form-control" id="lastName" name="lastName" required>
                            <div class="error-message" id="lastNameError">Please enter your last name</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="idNumber" class="form-label required-label">ID Number/Passport</label>
                            <input type="text" class="form-control" id="idNumber" name="idNumber" required>
                            <div class="error-message" id="idNumberError">Please enter your ID number or passport</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="dob" class="form-label required-label">Date of Birth</label>
                            <input type="date" class="form-control" id="dob" name="dob" required>
                            <div class="error-message" id="dobError">Please enter your date of birth</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label required-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                            <div class="error-message" id="emailError">Please enter a valid email address</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label required-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required>
                            <div class="error-message" id="phoneError">Please enter your phone number</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label required-label">Full Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2" required></textarea>
                        <div class="char-counter"><span id="addressCounter">0</span>/200 characters</div>
                        <div class="error-message" id="addressError">Please enter your address</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="country" class="form-label required-label">Country</label>
                            <select class="form-select" id="country" name="country" required>
                                <option value="">Select Country</option>
                                <option value="South Africa">South Africa</option>
                                <option value="United States">United States</option>
                                <option value="United Kingdom">United Kingdom</option>
                                <option value="Australia">Australia</option>
                                <option value="Canada">Canada</option>
                                <option value="Other">Other</option>
                            </select>
                            <div class="error-message" id="countryError">Please select your country</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="timezone" class="form-label required-label">Timezone</label>
                            <select class="form-select" id="timezone" name="timezone" required>
                                <option value="">Select Timezone</option>
                                <option value="GMT+2">GMT+2 (South Africa Standard Time)</option>
                                <option value="EST">EST (Eastern Standard Time)</option>
                                <option value="PST">PST (Pacific Standard Time)</option>
                                <option value="GMT">GMT (Greenwich Mean Time)</option>
                                <option value="AEST">AEST (Australian Eastern Standard Time)</option>
                                <option value="Other">Other</option>
                            </select>
                            <div class="error-message" id="timezoneError">Please select your timezone</div>
                        </div>
                    </div>
                </div>
                
                <!-- Position Information Section -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-briefcase me-2"></i>Position Information</h3>
                    
                    <div class="mb-3">
                        <label class="form-label required-label">Which construction position are you applying for?</label>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="position" id="siteManager" value="Site Manager" required>
                                    <label class="form-check-label" for="siteManager">Site Manager</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="position" id="projectManager" value="Project Manager">
                                    <label class="form-check-label" for="projectManager">Project Manager</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="position" id="quantitySurveyor" value="Quantity Surveyor">
                                    <label class="form-check-label" for="quantitySurveyor">Quantity Surveyor</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="position" id="siteSupervisor" value="Site Supervisor">
                                    <label class="form-check-label" for="siteSupervisor">Site Supervisor</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="position" id="safetyOfficer" value="Safety Officer">
                                    <label class="form-check-label" for="safetyOfficer">Safety Officer</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="position" id="constructionWorker" value="Construction Worker">
                                    <label class="form-check-label" for="constructionWorker">Construction Worker</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="position" id="equipmentOperator" value="Equipment Operator">
                                    <label class="form-check-label" for="equipmentOperator">Equipment Operator</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="position" id="siteClerk" value="Site Clerk">
                                    <label class="form-check-label" for="siteClerk">Site Clerk</label>
                                </div>
                            </div>
                        </div>
                        <div class="error-message" id="positionError">Please select a position</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="experience" class="form-label required-label">Years of Construction Experience</label>
                        <select class="form-select" id="experience" name="experience" required>
                            <option value="">Select Experience</option>
                            <option value="0-1">0-1 years</option>
                            <option value="1-3">1-3 years</option>
                            <option value="3-5">3-5 years</option>
                            <option value="5-10">5-10 years</option>
                            <option value="10+">10+ years</option>
                        </select>
                        <div class="error-message" id="experienceError">Please select your experience level</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="skills" class="form-label required-label">Construction Skills (Select all that apply)</label>
                        <select class="form-select" id="skills" name="skills[]" multiple size="5" required>
                            <option value="Blueprint Reading">Blueprint Reading</option>
                            <option value="Project Planning">Project Planning</option>
                            <option value="Safety Compliance">Safety Compliance</option>
                            <option value="Team Leadership">Team Leadership</option>
                            <option value="Quality Control">Quality Control</option>
                            <option value="Heavy Equipment Operation">Heavy Equipment Operation</option>
                            <option value="Concrete Work">Concrete Work</option>
                            <option value="Carpentry">Carpentry</option>
                            <option value="Masonry">Masonry</option>
                            <option value="Welding">Welding</option>
                            <option value="Electrical">Electrical</option>
                            <option value="Plumbing">Plumbing</option>
                            <option value="Scaffolding">Scaffolding</option>
                            <option value="Roofing">Roofing</option>
                            <option value="Tiling">Tiling</option>
                            <option value="Painting">Painting</option>
                        </select>
                        <div class="form-text">Hold Ctrl/Cmd to select multiple skills</div>
                        <div class="error-message" id="skillsError">Please select at least one skill</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="availability" class="form-label required-label">Weekly Availability (Hours)</label>
                        <input type="number" class="form-control" id="availability" name="availability" min="5" max="60" required>
                        <div class="error-message" id="availabilityError">Please enter your weekly availability (5-60 hours)</div>
                    </div>
                </div>
                
                <!-- Construction Qualifications Section -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-graduation-cap me-2"></i>Construction Qualifications & Certifications</h3>
                    
                    <div class="mb-3">
                        <label class="form-label required-label">Highest Construction/Trade Qualification</label>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="qualification" id="tradeCertificate" value="Trade Certificate" required>
                                    <label class="form-check-label" for="tradeCertificate">Trade Certificate</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="qualification" id="diploma" value="Diploma in Construction">
                                    <label class="form-check-label" for="diploma">Diploma in Construction</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="qualification" id="bachelors" value="Bachelor's Degree in Construction">
                                    <label class="form-check-label" for="bachelors">Bachelor's Degree in Construction</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="qualification" id="masters" value="Master's Degree in Construction">
                                    <label class="form-check-label" for="masters">Master's Degree in Construction</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="qualification" id="otherQual" value="Other">
                                    <label class="form-check-label" for="otherQual">Other (Specify)</label>
                                </div>
                            </div>
                        </div>
                        <div class="error-message" id="qualificationError">Please select your highest qualification</div>
                        
                        <div class="conditional-field mt-2" id="otherQualField">
                            <label for="otherQualText" class="form-label">Specify Qualification</label>
                            <input type="text" class="form-control" id="otherQualText" name="otherQualText">
                        </div>
                    </div>
                    
                    <!-- NEW: Accreditation Input -->
                    <div class="mb-3">
                        <label for="accreditation" class="form-label required-label">Professional Accreditation / Registration</label>
                        <input type="text" class="form-control" id="accreditation" name="accreditation" placeholder="e.g., SACPCMP, ECSA, SAIA, NHBRC, CIDB, etc." required>
                        <div class="form-text">Please enter your professional body registration or accreditation (e.g., SACPCMP Registration Number, ECSA Pr.Eng, etc.)</div>
                        <div class="error-message" id="accreditationError">Please enter your accreditation details</div>
                    </div>
                    
                    <!-- NEW: Accreditation Document Upload -->
                    <div class="mb-3">
                        <label for="accreditationDocument" class="form-label">Upload Accreditation Certificate (Optional)</label>
                        <input type="file" class="form-control" id="accreditationDocument" name="accreditationDocument" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="file-requirements">PDF, JPEG, or PNG, maximum 17MB</div>
                        <div class="file-info"><i class="fas fa-info-circle"></i> Upload your professional registration certificate if available</div>
                    </div>
                    
                    <!-- NEW: Company Registration Input -->
                    <div class="mb-3">
                        <label for="companyRegistration" class="form-label required-label">Company Registration Number (If applicable)</label>
                        <input type="text" class="form-control" id="companyRegistration" name="companyRegistration" placeholder="e.g., 2023/123456/07 or N/A" required>
                        <div class="form-text">Enter your company registration number or "N/A" if not applicable</div>
                        <div class="error-message" id="companyRegistrationError">Please enter your company registration number</div>
                    </div>
                    
                    <!-- NEW: Company Registration Document Upload -->
                    <div class="mb-3">
                        <label for="companyRegistrationDocument" class="form-label">Upload Company Registration Document (Optional)</label>
                        <input type="file" class="form-control" id="companyRegistrationDocument" name="companyRegistrationDocument" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="file-requirements">PDF, JPEG, or PNG, maximum 17MB</div>
                        <div class="file-info"><i class="fas fa-info-circle"></i> Upload CK document or company registration certificate if applicable</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="qualificationDetails" class="form-label">Qualification Details (Institution, Year, Field of Study)</label>
                        <textarea class="form-control" id="qualificationDetails" name="qualificationDetails" rows="3" placeholder="e.g., University of Johannesburg, 2020, BSc Construction Management"></textarea>
                        <div class="char-counter"><span id="qualDetailsCounter">0</span>/500 characters</div>
                    </div>
                </div>
                
                <!-- Document Uploads Section -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-file-upload me-2"></i>Required Documents</h3>
                    
                    <div class="mb-3">
                        <label for="idDocument" class="form-label required-label">ID Document / Passport</label>
                        <input type="file" class="form-control" id="idDocument" name="idDocument" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="file-requirements">PDF, JPEG, or PNG, maximum 17MB</div>
                        <div class="error-message" id="idDocumentError">Please upload your ID document</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="qualificationDocument" class="form-label">Qualification Certificate (Optional)</label>
                        <input type="file" class="form-control" id="qualificationDocument" name="qualificationDocument" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="file-requirements">PDF, JPEG, or PNG, maximum 17MB</div>
                    </div>
                </div>
                
                <!-- Additional Information Section -->
                <div class="form-section">
                    <h3 class="section-title"><i class="fas fa-info-circle me-2"></i>Additional Information</h3>
                    
                    <div class="mb-3">
                        <label class="form-label required-label">Do you have any medical condition/disability we should be aware of for site safety?</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="disability" id="disabilityNo" value="No" required>
                            <label class="form-check-label" for="disabilityNo">No</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="disability" id="disabilityYes" value="Yes">
                            <label class="form-check-label" for="disabilityYes">Yes</label>
                        </div>
                        <div class="error-message" id="disabilityError">Please select an option</div>
                        
                        <div class="conditional-field mt-2" id="disabilityDetailsField">
                            <label for="disabilityDetails" class="form-label">Please specify any medical conditions and accommodations you may require</label>
                            <textarea class="form-control" id="disabilityDetails" name="disabilityDetails" rows="2"></textarea>
                            <div class="char-counter"><span id="disabilityCounter">0</span>/300 characters</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label required-label">Do you have any criminal record?</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="criminalRecord" id="criminalNo" value="No" required>
                            <label class="form-check-label" for="criminalNo">No</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="criminalRecord" id="criminalYes" value="Yes">
                            <label class="form-check-label" for="criminalYes">Yes</label>
                        </div>
                        <div class="error-message" id="criminalRecordError">Please select an option</div>
                        
                        <div class="conditional-field mt-2" id="criminalDetailsField">
                            <label for="criminalDetails" class="form-label">Please provide details</label>
                            <textarea class="form-control" id="criminalDetails" name="criminalDetails" rows="2"></textarea>
                            <div class="char-counter"><span id="criminalCounter">0</span>/300 characters</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="coverLetter" class="form-label required-label">Cover Letter / Motivation</label>
                        <textarea class="form-control" id="coverLetter" name="coverLetter" rows="5" required placeholder="Tell us why you want to join IKWORX Construction and what makes you a good fit..."></textarea>
                        <div class="char-counter"><span id="coverLetterCounter">0</span>/1000 characters</div>
                        <div class="error-message" id="coverLetterError">Please provide a cover letter</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="references" class="form-label">Professional References (Name, Company, Phone, Email, Relationship)</label>
                        <textarea class="form-control" id="references" name="references" rows="3" placeholder="Provide at least 2 professional references from previous construction projects or employers"></textarea>
                        <div class="char-counter"><span id="referencesCounter">0</span>/500 characters</div>
                    </div>
                </div>
                
                <!-- Terms and Conditions -->
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                    <label class="form-check-label required-label" for="terms">I certify that the information provided is accurate and complete. I understand that false information may disqualify my application and may result in termination of employment.</label>
                    <div class="error-message" id="termsError">You must accept the terms</div>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="privacy" name="privacy" required>
                    <label class="form-check-label required-label" for="privacy">I consent to the processing of my personal data for recruitment purposes and for employment screening.</label>
                    <div class="error-message" id="privacyError">You must accept the privacy policy</div>
                </div>
                
                <!-- Submit Button -->
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-hard-hat me-2"></i>Submit Construction Application
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Set up conditional field display
            setupConditionalFields();
            
            // Set up form validation
            setupFormValidation();
            
            // Set up character counters
            setupCharacterCounters();
            
            // Set up real-time validation
            setupRealTimeValidation();
        });
        
        function setupConditionalFields() {
            // Other qualification field
            document.querySelectorAll('input[name="qualification"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    document.getElementById('otherQualField').style.display = 
                        (this.id === 'otherQual' && this.checked) ? 'block' : 'none';
                });
            });
            
            // Disability details field
            const disabilityYes = document.getElementById('disabilityYes');
            if (disabilityYes) {
                disabilityYes.addEventListener('change', function() {
                    document.getElementById('disabilityDetailsField').style.display = 
                        this.checked ? 'block' : 'none';
                });
            }
            
            // Criminal record details field
            const criminalYes = document.getElementById('criminalYes');
            if (criminalYes) {
                criminalYes.addEventListener('change', function() {
                    document.getElementById('criminalDetailsField').style.display = 
                        this.checked ? 'block' : 'none';
                });
            }
        }
        
        function setupCharacterCounters() {
            const textareas = [
                { id: 'address', counter: 'addressCounter', max: 200 },
                { id: 'qualificationDetails', counter: 'qualDetailsCounter', max: 500 },
                { id: 'disabilityDetails', counter: 'disabilityCounter', max: 300 },
                { id: 'criminalDetails', counter: 'criminalCounter', max: 300 },
                { id: 'coverLetter', counter: 'coverLetterCounter', max: 1000 },
                { id: 'references', counter: 'referencesCounter', max: 500 }
            ];
            
            textareas.forEach(item => {
                const textarea = document.getElementById(item.id);
                const counter = document.getElementById(item.counter);
                
                if (textarea && counter) {
                    textarea.addEventListener('input', function() {
                        counter.textContent = this.value.length;
                        
                        // Change color if approaching limit
                        if (this.value.length > item.max * 0.9) {
                            counter.style.color = '#c0392b';
                        } else if (this.value.length > item.max * 0.8) {
                            counter.style.color = '#e67e22';
                        } else {
                            counter.style.color = '#6c757d';
                        }
                    });
                    
                    // Initialize counter
                    counter.textContent = textarea.value.length;
                }
            });
        }
        
        function setupFormValidation() {
            const form = document.getElementById('jobApplicationForm');
            
            form.addEventListener('submit', function(event) {
                // Don't prevent default - let the form submit normally to PHP
                // But we can show progress bar if we want
                document.getElementById('progressContainer').style.display = 'block';
                animateProgressBar();
                
                // Let the form submit normally
                return true;
            });
        }
        
        function setupRealTimeValidation() {
            // Real-time email validation
            document.getElementById('email').addEventListener('blur', function() {
                if (this.value && !isValidEmail(this.value)) {
                    showError('emailError');
                } else {
                    hideError('emailError');
                }
            });
            
            // Real-time phone validation
            document.getElementById('phone').addEventListener('blur', function() {
                if (this.value && !isValidPhone(this.value)) {
                    showError('phoneError');
                } else {
                    hideError('phoneError');
                }
            });
        }
        
        function isValidEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
        
        function isValidPhone(phone) {
            const re = /^[\+]?[1-9][\d]{0,15}$/;
            return re.test(phone.replace(/[\s\-\(\)]/g, ''));
        }
        
        function showError(errorId) {
            const element = document.getElementById(errorId);
            if (element) element.style.display = 'block';
        }
        
        function hideError(errorId) {
            const element = document.getElementById(errorId);
            if (element) element.style.display = 'none';
        }
        
        function animateProgressBar() {
            const progressBar = document.getElementById('progressBar');
            const progressText = document.getElementById('progressText');
            let width = 0;
            
            const interval = setInterval(() => {
                if (width >= 100) {
                    clearInterval(interval);
                } else {
                    width += 2;
                    if (progressBar) progressBar.style.width = width + '%';
                    
                    if (progressText) {
                        if (width < 30) {
                            progressText.textContent = "Validating your construction experience...";
                        } else if (width < 60) {
                            progressText.textContent = "Processing your certifications...";
                        } else if (width < 90) {
                            progressText.textContent = "Finalizing your application...";
                        } else {
                            progressText.textContent = "Application submitted successfully!";
                        }
                    }
                }
            }, 50);
        }
    </script>
</body>
</html>