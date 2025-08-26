import os
import json
from bs4 import BeautifulSoup

# Set the extracted site directory
PROJECT_DIR = r"C:\xampp\htdocs\lookkool"


# File types to include
TEXT_FILE_EXTENSIONS = ['.php', '.html', '.htm', '.js', '.css']

# Output list
site_text_data = []

def extract_text_from_file(file_path):
    try:
        with open(file_path, "r", encoding="utf-8", errors="ignore") as file:
            content = file.read()
            soup = BeautifulSoup(content, 'html.parser')
            visible_texts = [line.strip() for line in soup.stripped_strings if line.strip()]
            return visible_texts
    except Exception as e:
        return []

# Traverse directory
for root, _, files in os.walk(PROJECT_DIR):
    for filename in files:
        if any(filename.endswith(ext) for ext in TEXT_FILE_EXTENSIONS):
            full_path = os.path.join(root, filename)
            text_lines = extract_text_from_file(full_path)
            if text_lines:
                site_text_data.append({
                    "file": os.path.relpath(full_path, PROJECT_DIR),
                    "lines": text_lines
                })

# Save to JSON
with open("website_extracted_text.json", "w", encoding="utf-8") as f:
    json.dump(site_text_data, f, indent=2, ensure_ascii=False)

print("✅ Done! Extracted content saved in 'website_extracted_text.json'")
