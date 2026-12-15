<label>Child's full name <input name="child_name" value="{{ $item?->child_name }}" required></label>
<label>MyKid number (12 digits, no dashes) <input name="my_kid_no" value="{{ $item?->my_kid_no }}" pattern="\d{12}" required></label>
<label>Date of birth <input type="date" name="birth_date" value="{{ $item?->birth_date->format('Y-m-d') }}" required></label>
<label>Gender
    <select name="gender">
        <option value="male" @selected($item?->gender === 'male')>Male</option>
        <option value="female" @selected($item?->gender === 'female')>Female</option>
    </select>
</label>
