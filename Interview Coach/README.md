# Interview Coach

**Live site:** [interviewcoach-tasmai.site.je](http://interviewcoach-tasmai.site.je) (hosted on InfinityFree)

An online registration app for mock interview coaching, built for Computer Science Engineering students. Students register through a three-step form, upload their resume and pick the roles and coaching areas they want. The details are saved in MySQL and shown back on a formatted confirmation page. A practice room with 23 interview questions across four tracks is included.

**Stack:** HTML, CSS, JavaScript, jQuery, Bootstrap 5, PHP (no framework), MySQL.

## Pages

| File | What it does |
| --- | --- |
| `index.php` | Landing page and the registration form (Bootstrap layout, jQuery validation and animations) |
| `register.php` | Handles the form POST: server-side validation, resume upload, multiple checkbox handling, `INSERT` into MySQL |
| `success.php` | Fetches one record by id and displays the submitted details in a styled summary |
| `registrations.php` | Fetches all records and displays them in a table with live search and a filter |
| `practice.html` | The practice room: question practice, progress and streaks (stored in the browser) |
| `sql/schema.sql` | Database and table definition |
| `includes/` | Database connection, configuration and shared header/footer |
| `uploads/` | Stored resumes (an `.htaccess` file blocks scripts and directory listing) |

## How the assignment requirements are covered

- **Bootstrap UI and theme:** Bootstrap 5 grid, forms and buttons, with a warm paper, sage and lime palette (`assets/css/theme.css`) matching the practice room.
- **jQuery animations:** staggered fade-in of cards, count-up counter, sliding multi-step form, shake on invalid groups, animated table filtering, smooth scrolling.
- **jQuery validation:** every field is checked on blur and before moving to the next step (name pattern, email, 10-digit mobile, age 16 to 60, at least one checkbox, future date, URL, resume type and size).
- **Server-side validation:** `register.php` checks every field again, rejects checkbox values that are not in the allowed list, checks for duplicate emails, and returns errors to the form with the user's input kept.
- **Insert:** prepared statement `INSERT` with `mysqli`.
- **Fetch and display:** `registrations.php` (all records plus summary numbers) and `success.php` (single record).
- **File upload:** resume must be PDF, DOC or DOCX, at most 2 MB; the real file type is checked with `finfo`; the file is saved with a unique name in `uploads/` and both the original and stored names go into the database.
- **Multiple checkboxes:** `target_roles[]` and `focus_areas[]` arrive as arrays, are filtered against the allowed options, and are stored as comma-separated text, then split back into tags when displayed.

## Run locally (XAMPP / WAMP / MAMP)

1. Copy this folder into `htdocs` (for example `htdocs/interview-coach`).
2. Start Apache and MySQL, open phpMyAdmin, and run `sql/schema.sql`.
3. The default settings in `includes/config.php` are `localhost`, user `root`, empty password, database `interview_coach`. If yours differ, copy `includes/config.local.example.php` to `includes/config.local.php` and edit it.
4. Visit `http://localhost/interview-coach/`.

## Deploy for free on InfinityFree (PHP + MySQL)

1. Sign up at [infinityfree.com](https://www.infinityfree.com) and create a hosting account with a free subdomain (for example `interviewcoach.infinityfreeapp.com`).
2. In the control panel open **MySQL Databases** and create a database. Note the **MySQL host**, **database name**, **username** and **password** shown there.
3. Open **phpMyAdmin** for that database, go to the **SQL** tab, and run only the `CREATE TABLE ...` part of `sql/schema.sql` (skip the `CREATE DATABASE` and `USE` lines).
4. Copy `includes/config.local.example.php` to `includes/config.local.php` and fill in the four values from step 2.
5. Open the **File Manager** (or connect with FileZilla using the FTP details), go into `htdocs`, delete the default `index2.html`, and upload everything inside this folder, including `includes/config.local.php` and `uploads/.htaccess`.
6. Open your subdomain. New accounts can take a few minutes before the site and database respond.

`config.local.php` is in `.gitignore`, so the password is uploaded to the host but never pushed to GitHub.

## Deploy with Docker (Render, Railway)

A `Dockerfile` is included. It needs a MySQL database from somewhere else (for example Railway's MySQL plugin). Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS` as environment variables, and run `sql/schema.sql` against that database once. On free plans the container's disk is temporary, so uploaded resumes are lost when it restarts.

## Note on privacy

`registrations.php` is public so the records can be demonstrated. In a real deployment it would sit behind an admin login.

## Learning sources for the practice room

- [UPES: CSE interview questions](https://www.upes.ac.in/blog/computer-science/cse-interview-questions)
- [InterviewBit: Computer science interview questions](https://www.interviewbit.com/computer-science-interview-questions/)
- [igmGuru: Computer science interview questions](https://www.igmguru.com/blog/computer-science-interview-questions)
- [GeeksforGeeks: Computer science subjects interview questions](https://www.geeksforgeeks.org/computer-science-fundamentals/computer-science-subjects-interview-questions/)
- [Indeed: Computer science interview questions](https://www.indeed.com/career-advice/interviewing/computer-science-interview-questions)
- [UPES: Internships for BTech CSE students](https://www.upes.ac.in/blog/computer-science/internship-for-btech-cse-students)
