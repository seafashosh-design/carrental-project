Optional: put official brand logos here as lowercase PNG files, e.g. toyota.png, hyundai.png, kia.png.
If a file exists for a car's brand it is shown on the car card; otherwise a coloured circle with the brand's first letter is shown.

-- NEW: Car preview images --

Create a folder at img/cars/ and add PNG files named after the car's plate_id (e.g. ABC-123.png).
The system will display the car's image instead of the SVG badge when a matching file exists.

Naming convention: <plate_id>.png
  Example: If a car has plate_id "ABC-123", place the image at img/cars/ABC-123.png

The image should be a side-view or 3/4 view of the car, ideally 200-300px wide.
Supported formats: PNG (recommended) or JPEG.

If no image file exists for a car's plate_id, the default SVG car drawing is shown.