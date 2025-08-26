# create_full_dataset.py

import json
import google.generativeai as genai
import os
import re
import time

# --- CONFIGURATION ---
API_KEY = 'AIzaSyDd1kyaZCDrVFml2AcKD4gWzi5Bb05Lofo'
SOURCE_JSON_FILE = 'website_extracted_text.json'
OUTPUT_FILE = 'training_data_updated.jsonl'
FILES_TO_PROCESS = [
    'privacy.html', 'cancellation.html', 'refund.html',
    'return.html', 'shipping.html', 'termsofsale.html'
]
# --- END OF CONFIGURATION ---

# --- MANUALLY CRAFTED KNOWLEDGE BASE ---
manual_qa_sets = {
    "Greetings & Closings": [
        {"textInput": "Hello", "output": "Hello! I'm the AI Assistant for Look Kool. How can I help you today?"},
        {"textInput": "hi there", "output": "Hi! How can I assist you with our products, policies, or store details?"},
        {"textInput": "thanks", "output": "You're welcome! Is there anything else I can help with today?"},
        {"textInput": "ok bye", "output": "Goodbye! Thank you for visiting Look Kool."}
    ],
    "Website Usage Guide": [
        {"textInput": "how do I use this website?", "output": "Of course! To shop with us, simply browse our products on the 'Shop' page. When you find something you like, click on it, select your size and color, and add it to your cart. You can then proceed to checkout from your cart."},
        {"textInput": "how do I find a product?", "output": "You can find products by browsing our categories on the main page or by going to the 'Shop' page. You can also use the search bar at the top of the page to look for something specific."},
        {"textInput": "where is my wishlist?", "output": "You can find your Wishlist by clicking on the heart icon (♥) in the top navigation bar. You must be logged in to view and manage your wishlist."}
    ],
    "Ordering Process": [
        {"textInput": "how can I buy something?", "output": "To make a purchase, first add an item to your cart. Then, click on the cart icon, review your order, and click 'Proceed to Checkout' to enter your shipping and payment details."},
        {"textInput": "I need help placing an order", "output": "I can guide you! First, find an item on the 'Shop' page. On the product's page, choose a size and color, then click the 'Add to Cart' button. After that, go to your cart to complete the payment."},
        {"textInput": "What payment methods do you accept?", "output": "We accept a wide range of payment methods through our secure gateway, including credit/debit cards, UPI, and net banking."}
    ],
    "Account Management": [
        {"textInput": "how do I reset my password?", "output": "To reset your password, please go to the 'Login' page and click on the 'Forgot Password?' link. You will receive instructions via email to set a new password."},
        {"textInput": "I forgot my password", "output": "No problem! Just visit the Login page and use the 'Forgot Password?' option to start the reset process."},
        {"textInput": "how do I see my past orders?", "output": "You can view your complete order history by logging into your account and visiting your 'Profile' page. The 'Order History' section will be there."}
    ],
    "Order Status Trigger": [
        {"textInput": "I need information about my order", "output": "I can certainly help with that. To look up your order, please provide the 10-digit mobile number you used to make the purchase."},
        {"textInput": "where is my stuff?", "output": "I can check on that for you. What is the 10-digit mobile number associated with your order?"},
        {"textInput": "can you track my order?", "output": "Yes, I can. Please tell me the 10-digit mobile number linked to your account."},
        {"textInput": "order status", "output": "To check your order status, please provide the 10-digit mobile number you used during checkout."}
    ]
}
# --- END OF MANUAL KNOWLEDGE BASE ---


def clean_html(raw_html):
    """Removes HTML tags and extra whitespace from a string."""
    cleanr = re.compile('<.*?>')
    cleantext = re.sub(cleanr, '', raw_html)
    cleantext = re.sub(r'\s+', ' ', cleantext)
    return cleantext.strip()

def generate_qa_from_text(policy_text, model):
    """Sends policy text to Gemini and asks it to generate Q&A pairs."""
    prompt = f"""
    You are an expert data creator for training a customer support chatbot for an e-commerce website called "Look Kool".
    Based ONLY on the Policy Text provided below, generate 5 to 7 realistic user questions and their corresponding concise, friendly answers.
    Your final output must be only a valid JSON array of objects, where each object has a "textInput" key and an "output" key. Do not add any other text.

    Policy Text:
    ---
    {policy_text}
    ---
    """
    try:
        response = model.generate_content(prompt)
        json_response_text = response.text.strip().replace("```json", "").replace("```", "").strip()
        qa_pairs = json.loads(json_response_text)
        return qa_pairs
    except Exception as e:
        print(f"  [!] Error parsing JSON from API. Skipping section. Raw API Error: {response.text if 'response' in locals() else 'No response object'}")
        return None

def main():
    print("--- Starting Full Chatbot Dataset Generation ---")
    
    if API_KEY == 'YOUR_GEMINI_API_KEY':
        print("\n[ERROR] Please replace 'YOUR_GEMINI_API_KEY' with your actual API key.")
        return

    try:
        with open(SOURCE_JSON_FILE, 'r', encoding='utf-8') as f:
            source_data = json.load(f)
    except FileNotFoundError:
        print(f"\n[ERROR] Source file not found: '{SOURCE_JSON_FILE}'.")
        return

    genai.configure(api_key=API_KEY)
    
    # =======================================================
    # THE FIX IS HERE: Using a current, valid model name.
    # =======================================================
    model = genai.GenerativeModel('gemini-1.5-pro-latest')
    
    all_qa_data = []

    print("\n[1/3] Processing manually crafted Q&A sets...")
    for category, examples in manual_qa_sets.items():
        all_qa_data.extend(examples)
        print(f"  - Added {len(examples)} examples from '{category}'")

    print("\n[2/3] Processing policy files with AI...")
    for file_entry in source_data:
        filename = file_entry.get('file')
        if filename in FILES_TO_PROCESS:
            print(f"\n  Processing '{filename}'...")
            html_content = "".join(file_entry.get('lines', []))
            plain_text = clean_html(html_content)
            
            if len(plain_text) < 50:
                print(f"    - Skipping '{filename}' (not enough content).")
                continue

            generated_pairs = generate_qa_from_text(plain_text, model)
            
            if generated_pairs and isinstance(generated_pairs, list):
                all_qa_data.extend(generated_pairs)
                print(f"    - AI generated {len(generated_pairs)} Q&A pairs.")
            else:
                 print(f"    - Failed to generate Q&A for '{filename}'.")

            print("    ... waiting 5 seconds for API rate limit.")
            time.sleep(5)
    
    print("\n[3/3] Writing final dataset...")
    if all_qa_data:
        unique_qa_data = list({json.dumps(d): d for d in all_qa_data}.values()) # Remove duplicates
        with open(OUTPUT_FILE, 'w', encoding='utf-8') as f:
            for item in unique_qa_data:
                if isinstance(item, dict) and 'textInput' in item and 'output' in item:
                    f.write(json.dumps(item) + '\n')
        
        print("\n--- SUCCESS ---")
        print(f"Generated a total of {len(unique_qa_data)} unique Q&A pairs.")
        print(f"Your comprehensive training dataset has been saved to '{OUTPUT_FILE}'.")
        print("You are now ready to fine-tune your model on Google Cloud.")
    else:
        print("\n--- FAILED ---")
        print("No Q&A pairs were generated. Please check for errors.")

if __name__ == '__main__':
    main()