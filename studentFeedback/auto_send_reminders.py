import time
import subprocess
import sys

# Email configuration
SENDER_EMAIL = "xig1pallavi.p@gmail.com"
APP_PASSWORD = "rhjgdzykkphvnqxo"
INTERVAL_SECONDS = 20

print("=" * 60)
print("Automatic Email Reminder System")
print("=" * 60)
print(f"Sender: {SENDER_EMAIL}")
print(f"Interval: Every {INTERVAL_SECONDS} seconds")
print("Press Ctrl+C to stop")
print("=" * 60)

count = 0
while True:
    count += 1
    print(f"\n[Run #{count}] Checking for pending feedback...")
    print(f"Time: {time.strftime('%Y-%m-%d %H:%M:%S')}")
    
    try:
        # Run the email script
        result = subprocess.run(
            ["python", "send_emails_python.py", SENDER_EMAIL, APP_PASSWORD],
            capture_output=True,
            text=True,
            cwd="C:\\xampps\\htdocs\\studentFeedback"
        )
        
        print(result.stdout)
        if result.stderr:
            print("Errors:", result.stderr)
            
    except Exception as e:
        print(f"Error: {str(e)}")
    
    print(f"\nWaiting {INTERVAL_SECONDS} seconds until next check...")
    time.sleep(INTERVAL_SECONDS)
