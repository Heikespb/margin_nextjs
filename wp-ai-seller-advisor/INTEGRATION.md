# WP AI Seller Advisor Plugin Integration Guide

## Overview

This WordPress plugin integrates your existing AI seller advisor system with WordPress sites. It connects to your centralized infrastructure while providing WordPress-specific functionality for settings management and administration.

## Files Included

- `wp-ai-seller-advisor.php` - Main plugin file
- `includes/class-*.php` - Core functionality classes
- `templates/*.php` - Admin page templates
- `assets/js/consultant-widget.js` - Frontend chat widget (your existing widget)
- `assets/css/*` - Styles for admin and frontend
- `assets/js/*` - JavaScript for admin and frontend

## How It Works

1. **Frontend Integration**: The plugin loads your existing `consultant-widget.js` on WordPress pages
2. **API Communication**: Chat messages are sent to your existing `ai-handler.php` endpoint
3. **Admin Interface**: WordPress admin provides settings for customizing the widget
4. **Conversation Tracking**: Local database tables track conversation metadata

## Configuration

1. Set your Client ID in the admin settings (default is 1)
2. Customize the widget name that appears to users
3. Adjust the AI prompt that guides conversation behavior
4. Add custom CSS to match your site's design

## Shortcode Usage

Use `[ai_seller_advisor]` to place the chat widget on specific pages/posts, or it will appear site-wide by default.

## Technical Details

The plugin maintains compatibility with your existing system:
- All AI processing continues through your central system
- Client configurations are handled by your `client_config.php`
- Telegram notifications work as before through your existing system
- Lead capture and CRM integration remain unchanged