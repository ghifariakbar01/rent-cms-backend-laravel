# Rent CMS Backend

This project is created using Laravel. This showcases a starting backend structure that manages properties, rooms, and tenants data, 
as well as payments.
This repo is still being updated and worked on as I explore the development of laravel framework, and backend frameworks in general.

## Available Functionality

This app consist of 7 controllers and models. The available endpoints are 32, but some are still developed while others are fully functional.
For auth sanctum is used as token-based requests for users accessing the endpoints.   

### Running

This project can be run locally via 

`php artisan serve` on localhost server

## ER Diagram 

![Diagram of Tables](assets/rent_cms.png)

There interconnected tables are the ones that I am most likely working with. Each table is connected with foreign ids, and hold values that are considered important to show.
During the creation of the tables, I also carefully consider the scalability and maintanability of each tables with respect to relations of each tables. In this stage and dealing with 
data in general I find very fun and entertaining to do.