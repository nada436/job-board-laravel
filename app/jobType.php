<?php

namespace App;

enum jobType:string
{
   case remote = 'remote';
    case onsite = 'onsite';
    case hybrid = 'hybrid';  
}

enum experience_level:string
{
   case junior = 'junior';
    case mid = 'mid';
    case senior = 'senior';  
}

enum job_status:string
{
   case pending = 'pending';
    case approved = 'approved';
    case rejected= 'rejected';  
}  