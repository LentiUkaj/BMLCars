# 📊 BML CARS ANALYTICS - QUICK REFERENCE

## 🏗️ ARCHITECTURE OVERVIEW

```
┌─────────────────────────────────────────────────────────────────┐
│                    ADMIN DASHBOARD                              │
│                  (admin_page.php)                               │
│                                                                  │
│  ┌──────────────────────┬───────────────────────────────────┐  │
│  │   📊 DASHBOARD TAB   │   🚗 CARS MANAGEMENT TAB          │  │
│  ├──────────────────────┴───────────────────────────────────┤  │
│  │                                                           │  │
│  │  ┌─────────────────────────────────────────────────────┐ │  │
│  │  │ STATISTICS CARDS                                    │ │  │
│  │  │ • Total Cars         • Total Favorites             │ │  │
│  │  │ • Total Views        • Avg Views per Car           │ │  │
│  │  └─────────────────────────────────────────────────────┘ │  │
│  │                                                           │  │
│  │  ┌─────────────────────────────────────────────────────┐ │  │
│  │  │ CHARTS (Chart.js)                                   │ │  │
│  │  │ ├─ Daily Views (Line Chart - Last 7 Days)          │ │  │
│  │  │ └─ Top 5 Views vs Favorites (Bar Chart)            │ │  │
│  │  └─────────────────────────────────────────────────────┘ │  │
│  │                                                           │  │
│  │  ┌─────────────────────────────────────────────────────┐ │  │
│  │  │ TOP LISTS                                           │ │  │
│  │  │ ├─ Top 5 Most Viewed Cars (👀)                     │ │  │
│  │  │ └─ Top 5 Most Favorited Cars (❤️)                 │ │  │
│  │  └─────────────────────────────────────────────────────┘ │  │
│  │                                                           │  │
│  └───────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────┐
│                     CAR DETAILS PAGE                             │
│                  (car_details.php)                              │
│                                                                  │
│  [Car Image]                 [Car Details]                      │
│                             👀 42 Views                         │
│                             ❤️ 8 Favorites                       │
│                             Model, Year, Price                  │
│                             [Buttons]                           │
│                                                                  │
│  └─ Increments view_count (once per session)                   │
│  └─ Logs to car_views table                                    │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────┐
│                     DATABASE SCHEMA                              │
│                                                                  │
│  cars (existing + new columns)                                 │
│  ├─ id                ← Primary Key                            │
│  ├─ name                                                        │
│  ├─ model                                                       │
│  ├─ price                                                       │
│  ├─ year                                                        │
│  ├─ description                                                 │
│  ├─ view_count      ← NEW (tracks total views)                │
│  └─ favorite_count  ← NEW (tracks total favorites)            │
│                                                                  │
│  car_views (NEW - detailed tracking)                           │
│  ├─ id                ← Primary Key                            │
│  ├─ car_id            ← Foreign Key to cars                    │
│  ├─ user_email        ← Who viewed it                          │
│  ├─ viewed_at         ← When they viewed                       │
│  └─ user_ip           ← From where                             │
│                                                                  │
│  favorites (existing - unchanged)                              │
│  ├─ id                ← Primary Key                            │
│  ├─ user_email                                                 │
│  └─ car_id                                                     │
└─────────────────────────────────────────────────────────────────┘
```

## 🔄 DATA FLOW

### View Tracking Flow
```
User visits car_details.php?id=5
    ↓
PHP checks $_SESSION['viewed_cars']
    ↓
If car ID not in session:
    ├─ Add ID to session array
    ├─ Increment cars.view_count by 1
    └─ Log entry to car_views table
    ↓
Display car with updated count (👀 X Views)
```

### Favorite Toggle Flow
```
User clicks "Add to Favorites"
    ↓
PHP checks if favorite exists
    ↓
If EXISTS:
    ├─ DELETE from favorites table
    └─ Decrement cars.favorite_count by 1
    ↓
If NOT EXISTS:
    ├─ INSERT into favorites table
    └─ Increment cars.favorite_count by 1
    ↓
Redirect back to car details page
    ↓
Display updated favorite count (❤️ X Favorites)
```

### Dashboard Data Collection Flow
```
Admin opens admin_page.php?tab=dashboard
    ↓
Query 1: COUNT(*) FROM cars
    → Total Cars
    ↓
Query 2: SUM(view_count) FROM cars
    → Total Views
    ↓
Query 3: SUM(favorite_count) FROM cars
    → Total Favorites
    ↓
Query 4: SELECT TOP 5 BY view_count FROM cars
    → Top Viewed Cars List + Chart Data
    ↓
Query 5: SELECT TOP 5 BY favorite_count FROM cars
    → Top Favorited Cars List
    ↓
Query 6: GROUP BY date FROM car_views LAST 7 DAYS
    → Daily Trends for Chart
    ↓
Display with Chart.js visualizations
```

## 📈 CHARTS EXPLAINED

### Chart 1: Daily Views (Line Chart)
```
Views
  │     ╱╲
  │    ╱  ╲    ╱╲
  │   ╱    ╲  ╱  ╲___
  ├───────────────────→ Last 7 Days
```
- Shows view volume over time
- Helps identify traffic patterns
- Line with filled area for visual appeal

### Chart 2: Top 5 - Views vs Favorites (Bar Chart)
```
      Views  Favorites
Car1: ██████ ████
Car2: █████  ███
Car3: ████   ██
Car4: ███    █
Car5: ██     ███
```
- Side-by-side comparison
- Teal bars for views, pink for favorites
- Shows engagement patterns

## 📱 RESPONSIVE DESIGN

```
Desktop (> 900px)                Mobile (< 900px)
┌──────────────────┐            ┌──────────┐
│ Chart 1  Chart 2 │            │ Chart 1  │
│ Chart 3  Chart 4 │            │ Chart 2  │
│ List 1   List 2  │            │ Chart 3  │
│ List 4   List 5  │            │ Chart 4  │
└──────────────────┘            │ List 1   │
                                 │ List 2   │
All charts stack properly        │ List 3   │
on smaller screens              └──────────┘
```

## 🔐 SECURITY FEATURES

✅ SQL Injection Prevention
  - Using mysqli queries properly
  - Input escaping for sensitive data

✅ Authentication
  - Admin-only dashboard access
  - Role-based access control

✅ Session Management
  - Unique view tracking per session
  - IP & email logging for audit trail

## 🎯 KEY NUMBERS & METRICS

| Metric | Calculation | Example |
|--------|-------------|---------|
| Total Views | SUM of all car view_counts | 1,250 |
| Total Favorites | SUM of all car favorite_counts | 145 |
| Total Cars | COUNT of all cars | 32 |
| Avg Views | Total Views / Total Cars | 39 views/car |
| View Rate | Total Views / Total Cars | 39% |
| Favorite Rate | Total Favorites / Total Cars | 4.5% |

## 🚀 API ENDPOINTS (PHP Files Used)

| Endpoint | Method | Purpose |
|----------|--------|---------|
| car_details.php?id=X | GET | View car + increment counter |
| favorite.php?car_id=X | GET | Toggle favorite + update count |
| admin_page.php | GET | Dashboard page |
| admin_page.php?tab=dashboard | GET | Dashboard statistics |
| admin_page.php?tab=cars | GET | Car management |

## 💾 DATABASE INDEXES

Added for performance:
```sql
KEY (car_id) on car_views       -- For quick lookups
KEY (viewed_at) on car_views    -- For date-range queries
```

## 📊 SAMPLE DATA QUERIES

Get top car by views:
```sql
SELECT name, view_count FROM cars ORDER BY view_count DESC LIMIT 1;
```

Get daily views for last 7 days:
```sql
SELECT DATE(viewed_at) as date, COUNT(*) as count 
FROM car_views 
WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
GROUP BY DATE(viewed_at);
```

Get engagement score (views + favorites combined):
```sql
SELECT name, (view_count + favorite_count) as engagement
FROM cars 
ORDER BY engagement DESC;
```

---

**Last Updated**: April 2026
**Status**: ✅ Production Ready
