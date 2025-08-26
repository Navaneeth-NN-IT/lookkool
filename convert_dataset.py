# convert_dataset.py

import json

# --- CONFIGURATION ---
# The name of your existing JSONL file with 'prompt' and 'completion'
INPUT_FILE_NAME = 'training_data_updated1.jsonl' 

# The name of the new, correctly formatted output file
OUTPUT_FILE_NAME = 'training_data_final_format.jsonl'
# --- END OF CONFIGURATION ---

def convert_dataset():
    """Reads the old format and writes the new, correct format."""
    
    print(f"--- Starting dataset conversion ---")
    print(f"Reading from: {INPUT_FILE_NAME}")

    new_data = []
    try:
        with open(INPUT_FILE_NAME, 'r', encoding='utf-8') as f_in:
            for line in f_in:
                # Load the JSON object from each line
                old_data = json.loads(line)
                
                prompt_text = old_data.get('prompt')
                completion_text = old_data.get('completion')

                if not prompt_text or not completion_text:
                    print(f"[!] Warning: Skipping invalid line: {line.strip()}")
                    continue

                # Create the new, correct structure
                new_structure = {
                    "contents": [
                        {
                            "role": "user",
                            "parts": [{"text": prompt_text}]
                        },
                        {
                            "role": "model",
                            "parts": [{"text": completion_text}]
                        }
                    ]
                }
                new_data.append(new_structure)
                
    except FileNotFoundError:
        print(f"[ERROR] Input file not found: '{INPUT_FILE_NAME}'. Please make sure it's in the same folder as this script.")
        return
    except Exception as e:
        print(f"[ERROR] An error occurred while reading the file: {e}")
        return

    if not new_data:
        print("[ERROR] No valid data was converted. The input file might be empty or in the wrong format.")
        return

    # Write the newly formatted data to the output file
    with open(OUTPUT_FILE_NAME, 'w', encoding='utf-8') as f_out:
        for item in new_data:
            f_out.write(json.dumps(item) + '\n')
            
    print(f"\n--- SUCCESS ---")
    print(f"Successfully converted {len(new_data)} examples.")
    print(f"Your new, correctly formatted file is saved as: '{OUTPUT_FILE_NAME}'")
    print("Please upload THIS NEW FILE to Google Cloud for tuning.")


if __name__ == '__main__':
    convert_dataset()