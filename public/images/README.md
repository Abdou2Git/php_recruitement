# How to Add Tekup University Logo

## Steps to add the logo:

1. **Download the Tekup University logo:**
   - Visit the official Tekup website: https://www.tekup.tn/
   - Or search for "Tekup University logo" and download the official logo
   - Preferred format: PNG with transparent background
   - Recommended size: At least 200px width

2. **Save the logo file:**
   - Save the logo as `tekup-logo.png`
   - Place it in this directory: `C:\Users\Mariem\Desktop\php_project\public\images\`
   - The file should be named exactly: `tekup-logo.png`

3. **Alternative formats:**
   - If you have a different format (JPG, SVG), you can use it
   - Just rename it to `tekup-logo.png` or update the path in `templates/base.html.twig`

4. **Where the logo appears:**
   - Top navigation bar (left side, 40px height)
   - Footer (center, 30px height)

5. **If logo doesn't show:**
   - Make sure the file is named exactly `tekup-logo.png`
   - Check the file path is correct
   - Clear browser cache (Ctrl + F5)
   - Clear Symfony cache: `php bin/console cache:clear`

## Current Setup:
The application is configured to display the Tekup logo in:
- **Navigation bar** - Next to "Recruitment Platform" text
- **Footer** - Above the copyright text

If the logo file is not found, the text will still display correctly without the image.
