#!/usr/bin/env python3
"""
Machine Learning Analytics Service for LunarMovie
Provides AI-powered insights and predictions
"""

import sys
import json
import pandas as pd
import numpy as np
from datetime import datetime, timedelta
from sklearn.linear_model import LinearRegression
from sklearn.ensemble import RandomForestRegressor
from sklearn.preprocessing import StandardScaler
from sklearn.cluster import KMeans
from sklearn.metrics import r2_score
import warnings
warnings.filterwarnings('ignore')

# Database connection
import mysql.connector
from mysql.connector import Error

class LunarMovieAnalytics:
    def __init__(self):
        # Database configuration - MATCH YOUR PHP CONFIGURATION
        self.db_config = {
            'host': 'localhost',
            'port': 3307,  # Changed from string to integer
            'database': 'lunarmovie',
            'user': 'root',
            'password': '',
            'charset': 'utf8mb4',
            'use_pure': True
        }
        self.model_path = '../ml_models/'
        
    def get_connection(self):
        try:
            # Try to connect with proper port
            connection = mysql.connector.connect(**self.db_config)
            return connection
        except Error as e:
            print(f"Error connecting to database: {e}", file=sys.stderr)
            # Try alternative connection without port
            try:
                alt_config = self.db_config.copy()
                alt_config.pop('port', None)
                connection = mysql.connector.connect(**alt_config)
                return connection
            except Error as e2:
                print(f"Alternative connection failed: {e2}", file=sys.stderr)
                return None
        except Exception as e:
            print(f"Unexpected error: {e}", file=sys.stderr)
            return None
    
    def get_analytics_data(self):
        """Fetch all analytics data from database"""
        conn = self.get_connection()
        if not conn:
            return None
            
        cursor = conn.cursor(dictionary=True)
        
        try:
            # Get user data
            cursor.execute("""
                SELECT 
                    id, created_at, role, status,
                    DATE(created_at) as registration_date
                FROM users 
                WHERE role NOT IN ('superadmin', 'admin', 'staff')
            """)
            users = cursor.fetchall()
            
            # Get movie data
            cursor.execute("""
                SELECT 
                    id, title, views, total_downloads, total_watches,
                    rating, trending_score, created_at, category_id,
                    release_date
                FROM movies 
                WHERE status = 'published'
            """)
            movies = cursor.fetchall()
            
            # Get watch history
            cursor.execute("""
                SELECT 
                    id, user_id, movie_id, watched_at,
                    DATE(watched_at) as watch_date,
                    HOUR(watched_at) as watch_hour
                FROM watch_history
            """)
            watch_history = cursor.fetchall()
            
            # Get download logs
            cursor.execute("""
                SELECT 
                    id, user_id, movie_id, created_at,
                    DATE(created_at) as download_date,
                    status
                FROM download_logs
                WHERE status = 'success'
            """)
            downloads = cursor.fetchall()
            
            # Get user activity
            cursor.execute("""
                SELECT 
                    id, user_id, activity_type, created_at,
                    DATE(created_at) as activity_date,
                    HOUR(created_at) as activity_hour
                FROM user_activity
            """)
            activities = cursor.fetchall()
            
            # Get movie reviews
            cursor.execute("""
                SELECT 
                    id, movie_id, rating, created_at
                FROM movie_reviews
                WHERE status = 'approved'
            """)
            reviews = cursor.fetchall()
            
            cursor.close()
            conn.close()
            
            return {
                'users': users,
                'movies': movies,
                'watch_history': watch_history,
                'downloads': downloads,
                'activities': activities,
                'reviews': reviews
            }
        except Error as e:
            print(f"Query error: {e}", file=sys.stderr)
            cursor.close()
            conn.close()
            return None
    
    def calculate_trends(self, data):
        """Calculate trending patterns using time series analysis"""
        if not data or not data.get('watch_history'):
            return {
                'daily': [],
                'hourly': [],
                'weekly': [],
                'monthly': []
            }
        
        try:
            # Convert to DataFrame
            df = pd.DataFrame(data['watch_history'])
            if len(df) == 0:
                return {'daily': [], 'hourly': [], 'weekly': [], 'monthly': []}
                
            df['watched_at'] = pd.to_datetime(df['watched_at'])
            df['date'] = df['watched_at'].dt.date
            
            # Daily trends
            daily_trends = df.groupby('date').size().reset_index(name='count')
            daily_trends = daily_trends.sort_values('date').tail(30)
            daily_trends = daily_trends.replace({np.nan: None}).to_dict('records')
            
            # Hourly trends
            hourly_trends = df.groupby('watch_hour').size().reset_index(name='count')
            hourly_trends = hourly_trends.sort_values('watch_hour')
            hourly_trends = hourly_trends.replace({np.nan: None}).to_dict('records')
            
            # Weekly trends
            df['week'] = df['watched_at'].dt.isocalendar().week
            weekly_trends = df.groupby('week').size().reset_index(name='count')
            weekly_trends = weekly_trends.tail(12)
            weekly_trends = weekly_trends.replace({np.nan: None}).to_dict('records')
            
            # Monthly trends
            df['month'] = df['watched_at'].dt.month
            monthly_trends = df.groupby('month').size().reset_index(name='count')
            monthly_trends = monthly_trends.replace({np.nan: None}).to_dict('records')
            
            return {
                'daily': daily_trends,
                'hourly': hourly_trends,
                'weekly': weekly_trends,
                'monthly': monthly_trends
            }
        except Exception as e:
            print(f"Trend calculation error: {e}", file=sys.stderr)
            return {'daily': [], 'hourly': [], 'weekly': [], 'monthly': []}
    
    def predict_future_trends(self, data):
        """Predict future views using linear regression"""
        if not data or not data.get('watch_history'):
            return {'predictions': [], 'confidence': 0}
        
        try:
            df = pd.DataFrame(data['watch_history'])
            if len(df) < 7:
                return {'predictions': [], 'confidence': 0}
                
            df['watched_at'] = pd.to_datetime(df['watched_at'])
            df['date'] = df['watched_at'].dt.date
            
            # Aggregate daily views
            daily_views = df.groupby('date').size().reset_index(name='views')
            daily_views = daily_views.sort_values('date')
            
            if len(daily_views) < 7:
                return {'predictions': [], 'confidence': 0}
            
            # Prepare data for prediction
            daily_views['day_num'] = range(len(daily_views))
            
            X = daily_views[['day_num']].values
            y = daily_views['views'].values
            
            # Train model
            model = LinearRegression()
            model.fit(X, y)
            
            # Predict next 7 days
            last_day = daily_views['day_num'].max()
            future_days = np.array(range(last_day + 1, last_day + 8)).reshape(-1, 1)
            predictions = model.predict(future_days)
            
            # Calculate confidence (R² score)
            y_pred = model.predict(X)
            confidence = r2_score(y, y_pred)
            
            # Get dates for predictions
            last_date = daily_views['date'].max()
            future_dates = [last_date + timedelta(days=i+1) for i in range(7)]
            
            return {
                'predictions': [
                    {
                        'date': date.strftime('%Y-%m-%d'),
                        'predicted_views': max(0, int(pred))
                    }
                    for date, pred in zip(future_dates, predictions)
                ],
                'confidence': round(confidence * 100, 2) if not np.isnan(confidence) else 0
            }
        except Exception as e:
            print(f"Prediction error: {e}", file=sys.stderr)
            return {'predictions': [], 'confidence': 0}
    
    def analyze_user_behavior(self, data):
        """Analyze user behavior patterns using clustering"""
        if not data or not data.get('activities'):
            return {'segments': []}
        
        try:
            df = pd.DataFrame(data['activities'])
            if len(df) < 3:
                return {'segments': []}
                
            df['created_at'] = pd.to_datetime(df['created_at'])
            
            # User activity patterns
            user_activity = df.groupby('user_id').agg({
                'id': 'count',
                'activity_type': lambda x: x.mode()[0] if len(x) > 0 else 'view'
            }).rename(columns={'id': 'activity_count'})
            
            if len(user_activity) < 3:
                return {'segments': []}
            
            # Prepare features for clustering
            features = user_activity[['activity_count']].values
            
            # Normalize
            scaler = StandardScaler()
            features_scaled = scaler.fit_transform(features)
            
            # Apply K-Means clustering
            n_clusters = min(3, len(user_activity))
            kmeans = KMeans(n_clusters=n_clusters, random_state=42, n_init=10)
            clusters = kmeans.fit_predict(features_scaled)
            
            user_activity['segment'] = clusters
            
            # Define segment labels
            segment_labels = {
                0: 'Casual Users',
                1: 'Active Users',
                2: 'Power Users'
            }
            
            segments = []
            for segment in set(clusters):
                segment_users = user_activity[user_activity['segment'] == segment]
                segments.append({
                    'name': segment_labels.get(segment, f'Segment {segment}'),
                    'count': int(len(segment_users)),
                    'avg_activity': int(segment_users['activity_count'].mean())
                })
            
            return {'segments': segments}
        except Exception as e:
            print(f"User behavior analysis error: {e}", file=sys.stderr)
            return {'segments': []}
    
    def get_content_recommendations(self, data):
        """Get content recommendations based on popularity and trends"""
        if not data or not data.get('movies'):
            return []
        
        try:
            movies_df = pd.DataFrame(data['movies'])
            if len(movies_df) == 0:
                return []
            
            # Calculate engagement score
            movies_df['engagement_score'] = (
                movies_df['views'].fillna(0) * 0.3 +
                movies_df['total_watches'].fillna(0) * 0.4 +
                movies_df['total_downloads'].fillna(0) * 0.3
            )
            
            # Get top recommendations
            recommendations = movies_df.nlargest(10, 'engagement_score')[
                ['id', 'title', 'views', 'total_watches', 'total_downloads', 'rating', 'engagement_score']
            ].fillna(0).to_dict('records')
            
            # Convert numpy types to Python native types
            for rec in recommendations:
                for key, value in rec.items():
                    if hasattr(value, 'item'):
                        rec[key] = value.item()
            
            return recommendations
        except Exception as e:
            print(f"Content recommendations error: {e}", file=sys.stderr)
            return []
    
    def get_anomaly_detection(self, data):
        """Detect anomalies in user activity"""
        if not data or not data.get('activities'):
            return {'anomalies': []}
        
        try:
            df = pd.DataFrame(data['activities'])
            if len(df) < 14:
                return {'anomalies': []}
                
            df['created_at'] = pd.to_datetime(df['created_at'])
            df['date'] = df['created_at'].dt.date
            
            # Daily activity counts
            daily_activity = df.groupby('date').size().reset_index(name='count')
            
            if len(daily_activity) < 7:
                return {'anomalies': []}
            
            # Calculate moving average and standard deviation
            daily_activity['ma_7'] = daily_activity['count'].rolling(window=7).mean()
            daily_activity['std_7'] = daily_activity['count'].rolling(window=7).std()
            
            # Detect anomalies (activity > mean + 2*std)
            anomalies = daily_activity[
                (daily_activity['count'] > daily_activity['ma_7'] + 2 * daily_activity['std_7']) |
                (daily_activity['count'] < daily_activity['ma_7'] - 2 * daily_activity['std_7'])
            ]
            
            anomalies_list = []
            for _, row in anomalies.tail(10).iterrows():
                anomalies_list.append({
                    'date': row['date'].strftime('%Y-%m-%d') if hasattr(row['date'], 'strftime') else str(row['date']),
                    'count': int(row['count'])
                })
            
            return {'anomalies': anomalies_list}
        except Exception as e:
            print(f"Anomaly detection error: {e}", file=sys.stderr)
            return {'anomalies': []}
    
    def get_ai_insights(self, data):
        """Generate AI-powered insights"""
        insights = []
        
        try:
            # User growth insight
            if data and data.get('users') and len(data['users']) > 0:
                users_df = pd.DataFrame(data['users'])
                if len(users_df) > 0:
                    users_df['created_at'] = pd.to_datetime(users_df['created_at'])
                    users_by_month = users_df.groupby(users_df['created_at'].dt.to_period('M')).size()
                    
                    if len(users_by_month) >= 2:
                        growth = ((users_by_month.iloc[-1] - users_by_month.iloc[-2]) / users_by_month.iloc[-2]) * 100
                        if growth > 20:
                            insights.append(f"📈 User growth is accelerating! {growth:.1f}% increase this month.")
                        elif growth < -10:
                            insights.append(f"⚠️ User growth is slowing down. {growth:.1f}% decrease this month.")
                        else:
                            insights.append(f"📊 User growth is stable at {growth:.1f}% this month.")
            
            # Most popular movie insight
            if data and data.get('movies') and len(data['movies']) > 0:
                movies_df = pd.DataFrame(data['movies'])
                if len(movies_df) > 0 and 'views' in movies_df.columns:
                    top_movie = movies_df.nlargest(1, 'views').iloc[0]
                    insights.append(f"🎬 Most popular: '{top_movie['title']}' with {int(top_movie['views']):,} views.")
            
            # Peak hours insight
            if data and data.get('watch_history') and len(data['watch_history']) > 0:
                watch_df = pd.DataFrame(data['watch_history'])
                if len(watch_df) > 0 and 'watch_hour' in watch_df.columns:
                    peak_hour = watch_df.groupby('watch_hour').size().idxmax()
                    insights.append(f"⏰ Peak viewing time: {peak_hour}:00 - {peak_hour+1}:00")
            
            # Content rating insight
            if data and data.get('movies') and len(data['movies']) > 0:
                movies_df = pd.DataFrame(data['movies'])
                if 'rating' in movies_df.columns:
                    valid_ratings = movies_df[movies_df['rating'].notna() & (movies_df['rating'] > 0)]
                    if len(valid_ratings) > 0:
                        avg_rating = valid_ratings['rating'].mean()
                        if avg_rating > 7:
                            insights.append(f"⭐ Average content rating: {avg_rating:.1f}/10 - Great quality content!")
            
            # Total engagement insight
            if data and data.get('watch_history') and data.get('downloads'):
                total_watches = len(data['watch_history'])
                total_downloads = len(data['downloads'])
                if total_watches > 0 or total_downloads > 0:
                    insights.append(f"📺 Total engagement: {total_watches:,} watches and {total_downloads:,} downloads")
            
        except Exception as e:
            print(f"AI insights error: {e}", file=sys.stderr)
            insights.append("🤖 AI insights are being generated...")
        
        return insights if insights else ["🤖 No significant patterns detected yet. Check back later!"]
    
    def run_analysis(self):
        """Run complete analysis and return results"""
        data = self.get_analytics_data()
        if not data:
            return {'error': 'Failed to fetch data'}
        
        try:
            result = {
                'trends': self.calculate_trends(data),
                'predictions': self.predict_future_trends(data),
                'user_segments': self.analyze_user_behavior(data),
                'recommendations': self.get_content_recommendations(data),
                'anomalies': self.get_anomaly_detection(data),
                'ai_insights': self.get_ai_insights(data),
                'timestamp': datetime.now().isoformat()
            }
            return result
        except Exception as e:
            print(f"Analysis error: {e}", file=sys.stderr)
            return {'error': str(e)}

if __name__ == '__main__':
    try:
        analytics = LunarMovieAnalytics()
        result = analytics.run_analysis()
        # Convert any remaining numpy types to Python types
        print(json.dumps(result, default=str))
    except Exception as e:
        print(json.dumps({'error': str(e)}), file=sys.stderr)
        sys.exit(1)