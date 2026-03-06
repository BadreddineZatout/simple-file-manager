# Simple File Manager — PRD & Specs

## Objective

Build a secure file management system where authenticated users can upload, list, download, and delete their own files via a modern Vue 3 frontend and a Laravel API backend.

---

## Product Requirements

### 1. Authentication

- User registration, login, and logout
- Each user can only manage their own files (no cross-user access)

### 2. File Upload

- Allow single or multiple file uploads (max **5 files per request**)
- Accepted file types: **PDF, DOCX, PNG, JPG, ODT**

### 3. File Listing

- Paginated list of the authenticated user's uploaded files
- Display per file: name, size, type, and upload date
- Search files by name *(optional)*

### 4. File Actions

- **Download** — download the file
- **Delete** — remove the file with a confirmation prompt

---

## Technical Specifications

### Backend

- **Language/Framework:** PHP — Laravel 12
- RESTful API serving the Vue 3 frontend
- File storage scoped per user (no access to other users' files)

### Frontend

- **Framework:** Vue 3
- Consumes the Laravel API

### Infrastructure

- **Docker:** include a working `docker-compose.yml` to run the full project

### Version Control

- Use **Git** throughout development
- Host code in a **GitHub repository** (public or private)

---

## Deliverables

- GitHub repository containing:
  - Full source code
  - `README.md` with:
    - Setup instructions
    - Description of architecture choices *(optional)*
