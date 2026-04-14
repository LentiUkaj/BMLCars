# BML Cars - Analytics Dashboard Setup Guide

## Overview
This implementation adds **view tracking** and **favorite counting** to your car listing application with an **admin dashboard** featuring charts and statistics.

---

## 📋 WHAT'S INCLUDED

### 1. **Database Changes**
- Added `view_count` column to `cars` table
- Added `favorite_count` column to `cars` table  
- Created `car_views` table for detailed tracking (optional)

### 2. **Enhanced Features**
- **Auto View Tracking**: Each unique visitor to a car details page increments the view count
- **Favorite Count**: Tracks total times a car has been favorited
- **Admin Dashboard**: Beautiful dashboard with multiple tabs and data visualizations
- **Charts**: Line chart for daily views + bar chart comparing top viewed vs favorited cars

### 3. **Frontend Improvements**
- View and favorite count badges on car details page
- Admin table now shows view and favorite counts per car

---

## 🚀 SETUP INSTRUCTIONS

### Step 1: Update Your Database
Run the following SQL commands in phpMyAdmin or command line:

```sql
-- Add columns to cars table if they don't exist
ALTER TABLE cars ADD COLUMN view_count INT DEFAULT 0;
ALTER TABLE cars ADD COLUMN favorite_count INT DEFAULT 0;

-- Create car_views table for tracking (optional but recommended)
CREATE TABLE IF NOT EXISTS car_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    user_email VARCHAR(255),
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user_ip VARCHAR(45),
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE,
    KEY (car_id),
    KEY (viewed_at)
);
```

**Alternative**: Use the provided `migration.sql` file and run it directly.

### Step 2: Files Modified/Created
The following files have been automatically updated:

✅ **car_details.php** - Tracks views when users visit a car
✅ **favorite.php** - Increments/decrements favorite count
✅ **admin_page.php** - NEW dashboard with statistics and charts
✅ **migration.sql** - Database migration script (NEW)

### Step 3: Test the Implementation

1. **View Tracking Test**:
   - Open a car details page (first time)
   - View count should increment by 1
   - Refresh the page - count should stay the same (per session)

2. **Favorite Tracking Test**:
   - Click "Add to Favorites" on any car
   - Favorite count should increment by 1
   - Go to another car and add it to favorites - that car's favorite count increases

3. **Admin Dashboard Test**:
   - Log in as admin
   - Go to `/admin_page.php`
   - You should see the "Dashboard" tab with:
     - Total Cars, Total Views, Total Favorites cards
     - "Views Last 7 Days" line chart
     - "Top 5 - Views vs Favorites" bar chart
     - Top 5 Viewed Cars list
     - Top 5 Favorited Cars list

---

## 📊 ADMIN DASHBOARD FEATURES

### Dashboard Tab (Default View)
Shows at `/admin_page.php?tab=dashboard`

**Statistics Cards:**
- Total Cars
- Total Views (across all cars)
- Total Favorites (across all cars)
- Average Views per Car

**Charts:**
1. **Daily Views Chart** - Shows view trends over the last 7 days
2. **Top 5 Comparison** - Bar chart comparing views vs favorites for top 5 cars

**Top Lists:**
- Top 5 Most Viewed Cars
- Top 5 Most Favorited Cars

### Cars Management Tab
Shows at `/admin_page.php?tab=cars`

Your existing car management interface, enhanced to show:
- 👀 View count per car
- ❤️ Favorite count per car
- Edit and Delete options

---

## 🎨 DESIGN DETAILS

- Uses Chart.js for beautiful, responsive charts
- Clean card-based UI matching your existing design
- Teal accent color (#0ea5a4) for consistency
- Mobile responsive layout
- Tab-based navigation system

---

## 📱 FEATURES EXPLANATION

### View Tracking
- Tracks **unique views per session**
- Records:
  - View count (incremental)
  - User email (if logged in)
  - User IP address
  - Timestamp
- Prevents duplicate counting from page refreshes

### Favorite Tracking  
- Increments when favorited
- Decrements when unfavorited
- Cannot go below 0

### Dashboard Analytics
- Real-time statistics
- 7-day view trend
- Performance ranking of cars
- Engagement metrics

---

## 🔧 TECHNICAL NOTES

### Database Fields Added
```
cars.view_count INT DEFAULT 0
cars.favorite_count INT DEFAULT 0
```

### New Tables
```
car_views (
  - id (INT, auto increment, primary key)
  - car_id (INT, foreign key to cars)
  - user_email (VARCHAR 255)
  - viewed_at (TIMESTAMP, auto current)
  - user_ip (VARCHAR 45)
)
```

### Session Tracking
Uses `$_SESSION['viewed_cars']` array to prevent counting duplicate views from the same visitor in the same session.

---

## 🐛 TROUBLESHOOTING

**Q: Dashboard charts not showing?**
- Make sure Chart.js is loading (check browser console for errors)
- Verify you have data (add cars and visit them)

**Q: View count not incrementing?**
- Check that `car_views` table exists
- Verify session is working (check session ID)

**Q: Can't access admin dashboard?**
- Ensure you're logged in as admin
- Check that `role = 'admin'` in your user session

**Q: No data showing in charts?**
- You need to visit car detail pages and add favorites
- Charts show 7-day data, wait a few days for history

---

## 💡 FUTURE ENHANCEMENTS

Consider adding:
- Export statistics to PDF/Excel
- Weekly email reports
- User engagement metrics
- Favorite frequency by user
- Search rankings
- Price trend analytics
- Car performance scoring

---

## ✨ SUPPORT

If you encounter any issues:
1. Check the browser console for JavaScript errors
2. Check database connectivity
3. Verify all SQL columns were added
4. Clear browser cache and try again
5. Check file permissions on uploads folder

---

**Created**: April 2026
**Version**: 1.0
