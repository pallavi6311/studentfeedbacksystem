# -*- coding: utf-8 -*-
import smtplib
from email.mime.text import MIMEText
from email.mime.multipart import MIMEMultipart
import mysql.connector
from datetime import datetime
import sys
import os

# Fix Windows encoding
os.environ['PYTHONIOENCODING'] = 'utf-8'

# Get email credentials from command line arguments
if len(sys.argv) >= 3:
    SENDER_EMAIL = sys.argv[1]
    SENDER_PASSWORD = sys.argv[2]
else:
    SENDER_EMAIL = "subiebshiba5040@gmail.com"
    SENDER_PASSWORD = "PASTE_NEW_APP_PASSWORD_HERE"

SENDER_NAME = "Student Feedback System"

# Database Configuration
DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'students_feedback_db'
}

def send_email(to_email, to_name, courses):
    msg = MIMEMultipart()
    msg['From'] = f"{SENDER_NAME} <{SENDER_EMAIL}>"
    msg['To'] = to_email
    msg['Subject'] = "URGENT: Pending Course Feedback Required"

    course_list = "\n".join([f"- {c['course_name']} ({c['course_code']}) - Semester {c['semester']}"
                             for c in courses])

    body = f"""Dear {to_name},

This is a MANDATORY reminder that you have NOT submitted feedback for the following courses:

{course_list}

IMPORTANT: Submitting feedback is COMPULSORY for all students.
Please login immediately and complete your feedback:
http://localhost:8000/login_student.php

Failure to submit feedback may affect your academic records.

Thank you,
Student Feedback System
Sent by: {SENDER_EMAIL}
"""

    msg.attach(MIMEText(body, 'plain'))

    try:
        server = smtplib.SMTP('smtp.gmail.com', 587)
        server.starttls()
        server.login(SENDER_EMAIL, SENDER_PASSWORD)
        server.send_message(msg)
        server.quit()
        print(f"SUCCESS: Email sent to: {to_email}")
        return True
    except Exception as e:
        print(f"FAILED: Could not send to {to_email}: {str(e)}")
        return False

def get_students_with_pending_feedback():
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor(dictionary=True)

        query = """
            SELECT DISTINCT u.id, u.name, u.email, u.department
            FROM users u
            WHERE u.role = 'student'
        """
        cursor.execute(query)
        students = cursor.fetchall()

        student_data = []
        for student in students:
            course_query = """
                SELECT c.course_name, c.course_code, c.semester
                FROM courses c
                WHERE c.department = %s
                AND NOT EXISTS (
                    SELECT 1 FROM feedback_responses fr
                    WHERE fr.student_id = %s AND fr.course_id = c.id
                )
            """
            cursor.execute(course_query, (student['department'], student['id']))
            courses = cursor.fetchall()

            if len(courses) > 0:
                student_data.append({
                    'name': student['name'],
                    'email': student['email'],
                    'courses': courses
                })

        cursor.close()
        conn.close()
        return student_data

    except Exception as e:
        print(f"Database error: {str(e)}")
        return []

def main():
    print("=" * 60)
    print("Student Feedback Reminder System")
    print("=" * 60)
    print(f"Sender: {SENDER_EMAIL}")
    print(f"Time: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}")
    print("=" * 60)

    students = get_students_with_pending_feedback()

    if not students:
        print("\nNo students with pending feedback!")
        return

    print(f"\nFound {len(students)} student(s) with pending feedback\n")

    sent_count = 0
    failed_count = 0

    for student in students:
        print(f"\nSending to: {student['name']} ({student['email']})")
        print(f"Pending courses: {len(student['courses'])}")

        if send_email(student['email'], student['name'], student['courses']):
            sent_count += 1
        else:
            failed_count += 1

    print("\n" + "=" * 60)
    print(f"Successfully sent: {sent_count}")
    print(f"Failed: {failed_count}")
    print("=" * 60)

if __name__ == "__main__":
    main()
